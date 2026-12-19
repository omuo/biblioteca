<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Busca metadatos bibliográficos por ISBN en fuentes públicas. Los resultados son sugerencias:
 * nunca se guardan sin que el usuario los confirme en la vista previa.
 */
class IsbnLookup
{
    /** Resultado de cada fuente en la última búsqueda: ['Google Books' => 'límite diario agotado', ...]. */
    public array $notes = [];

    /** Hosts desde los que se permite descargar portadas. */
    public const COVER_HOSTS = ['books.google.com', 'covers.openlibrary.org', 'archive.org'];

    /** @return array<string, mixed>|null  Campos: title, subtitle, authors[], publisher, published, pages, language, summary, cover_url, source */
    public function find(string $isbn): ?array
    {
        $this->notes = [];
        foreach (['BNE' => fn () => (new BneSru)->byIsbn($isbn), 'Google Books' => fn () => $this->googleBooks($isbn), 'Open Library' => fn () => $this->openLibrary($isbn)] as $name => $source) {
            try {
                $r = $source();
                $this->notes[$name] ??= $r ? 'ok' : 'sin resultados';
            } catch (\Throwable $e) {
                $r = null; // una fuente caída no debe impedir probar la siguiente
                $this->notes[$name] = 'no se pudo consultar ('.class_basename($e).')';
            }
            if ($r && filled($r['title'] ?? null)) {
                return $r;
            }
        }

        return null;
    }

    /**
     * Consulta todas las fuentes (no se detiene en la primera) para que el usuario compare y elija, al estilo Calibre.
     *
     * @return list<array<string, mixed>>  Una ficha por fuente que tenga resultado, con 'covers' => [url, ...]
     */
    public function findAll(string $isbn): array
    {
        $this->notes = [];
        $out = [];
        foreach (['BNE' => fn () => (new BneSru)->byIsbn($isbn), 'Google Books' => fn () => $this->googleBooks($isbn), 'Open Library' => fn () => $this->openLibrary($isbn)] as $name => $source) {
            try {
                $r = $source();
                $this->notes[$name] ??= $r ? 'ok' : 'sin resultados';
            } catch (\Throwable $e) {
                $r = null;
                $this->notes[$name] = 'no se pudo consultar ('.class_basename($e).')';
            }
            if ($r && filled($r['title'] ?? null)) {
                foreach (['pages', 'weight_g'] as $n) {
                    if (isset($r[$n]) && (int) $r[$n] <= 0) {
                        $r[$n] = null; // las fuentes devuelven 0 cuando no lo saben
                    }
                }
                if (! empty($r['url'])) {
                    $r['url'] = preg_replace('/^http:/', 'https:', $r['url']);
                }
                $r['covers'] = array_values(array_unique(array_filter(array_merge((array) ($r['covers'] ?? []), [$r['cover_url'] ?? null]))));
                $out[] = $r;
            }
        }

        // Portada de Open Library por ISBN aunque su ficha no exista; si no hay imagen devuelve 404 y la galería la descarta.
        if ($out) {
            $out[array_key_last($out)]['covers'][] = 'https://covers.openlibrary.org/b/isbn/'.$isbn.'-L.jpg?default=false';
        }

        return $out;
    }

    /** Campos que se pueden fusionar entre fuentes. */
    public const FIELDS = ['title', 'subtitle', 'original_title', 'authors', 'author_sort', 'publisher', 'place', 'published', 'edition_number', 'pages', 'language', 'series', 'genre', 'dewey', 'udc', 'subjects', 'summary', 'contents', 'illustrations', 'dimensions', 'weight_g', 'binding', 'oclc', 'lccn', 'legal_deposit', 'url', 'notes'];

    /**
     * Ficha propuesta: para cada campo, el primer valor no vacío por orden de fuentes (BNE, Google, Open Library).
     *
     * @param  list<array<string, mixed>>  $candidates
     * @return array<string, mixed>
     */
    public static function merge(array $candidates): array
    {
        $m = [];
        foreach (self::FIELDS as $f) {
            foreach ($candidates as $c) {
                $v = $c[$f] ?? null;
                if (is_array($v) ? count($v) > 0 : filled($v)) {
                    $m[$f] = $v;
                    break;
                }
            }
        }
        // Los textos más largos suelen ser la mejor sinopsis.
        $summaries = array_filter(array_column($candidates, 'summary'));
        if ($summaries) {
            usort($summaries, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
            $m['summary'] = $summaries[0];
        }
        $m['cover_url'] = collect($candidates)->pluck('covers')->flatten()->filter()->first();

        return $m;
    }

    /**
     * Búsqueda por título y/o autor (para obras sin ISBN). Devuelve sugerencias de BNE y Google Books;
     * una fuente caída se anota en $notes y no impide ver las demás.
     *
     * @return list<array<string, mixed>>
     */
    public function search(?string $title, ?string $author): array
    {
        $this->notes = [];
        $all = [];
        foreach (['BNE' => fn () => (new BneSru)->search($title, $author), 'Google Books' => fn () => $this->googleSearch($title, $author)] as $name => $source) {
            try {
                $r = $source();
                $this->notes[$name] ??= $r ? 'ok' : 'sin resultados';
                $all = array_merge($all, $r);
            } catch (\Throwable $e) {
                $this->notes[$name] = 'no se pudo consultar ('.class_basename($e).')';
            }
        }

        return $all;
    }

    /** @return list<array<string, mixed>> */
    private function googleSearch(?string $title, ?string $author): array
    {
        $q = trim(implode(' ', array_filter([
            filled($title) ? 'intitle:'.str_replace('"', '', $title) : null,
            filled($author) ? 'inauthor:'.str_replace('"', '', $author) : null,
        ])));
        $res = Http::timeout(8)->acceptJson()->get('https://www.googleapis.com/books/v1/volumes', array_filter(['q' => $q, 'maxResults' => 10, 'key' => self::googleKey()]));
        if (! $res->successful()) {
            $this->notes['Google Books'] = 'error HTTP '.$res->status();

            return [];
        }
        $out = [];
        foreach ($res->json('items') ?? [] as $item) {
            $v = $item['volumeInfo'] ?? [];
            if (empty($v['title'])) {
                continue;
            }
            $isbn = collect($v['industryIdentifiers'] ?? [])->firstWhere('type', 'ISBN_13')['identifier'] ?? collect($v['industryIdentifiers'] ?? [])->firstWhere('type', 'ISBN_10')['identifier'] ?? null;
            $out[] = [
                'title' => $v['title'], 'subtitle' => $v['subtitle'] ?? null, 'authors' => array_values($v['authors'] ?? []),
                'publisher' => $v['publisher'] ?? null, 'published' => isset($v['publishedDate']) ? substr($v['publishedDate'], 0, 10) : null,
                'pages' => $v['pageCount'] ?? null, 'language' => Languages::normalize($v['language'] ?? null), 'summary' => $v['description'] ?? null,
                'isbn' => $isbn ? Isbn::clean($isbn) : null, 'cover_url' => null, 'source' => 'Google Books',
            ];
        }

        return $out;
    }

    public static function googleKey(): ?string
    {
        if ($k = config('services.google_books.key')) {
            return $k;
        }
        try {
            $v = Setting::get('google_books_key');

            return $v ? Crypt::decryptString($v) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function googleBooks(string $isbn): ?array
    {
        $key = self::googleKey();
        foreach (['isbn:'.$isbn, $isbn] as $q) {
            $res = Http::timeout(8)->acceptJson()->get('https://www.googleapis.com/books/v1/volumes', array_filter(['q' => $q, 'maxResults' => 1, 'key' => $key]));
            if ($res->status() === 429 || $res->status() === 403) {
                $this->notes['Google Books'] = $key ? 'clave rechazada o límite agotado (HTTP '.$res->status().')' : 'límite diario agotado: hace falta una clave gratuita (HTTP '.$res->status().')';

                return null;
            }
            if (! $res->successful()) {
                $this->notes['Google Books'] = 'error HTTP '.$res->status();

                return null;
            }
            $v = $res->json('items.0.volumeInfo');
            if ($v) {
                break;
            }
        }
        if (empty($v)) {
            return null;
        }
        $cover = $v['imageLinks']['thumbnail'] ?? $v['imageLinks']['smallThumbnail'] ?? null;

        $cover = $cover ? str_replace('http://', 'https://', $cover) : null;
        $subjects = collect($v['categories'] ?? [])->flatMap(fn ($c) => preg_split('/\s*\/\s*/', $c))->map(fn ($t) => trim($t))->filter()->unique()->values()->all();

        return [
            'title' => $v['title'] ?? null, 'subtitle' => $v['subtitle'] ?? null,
            'authors' => array_values($v['authors'] ?? []), 'publisher' => $v['publisher'] ?? null,
            'published' => isset($v['publishedDate']) ? substr($v['publishedDate'], 0, 10) : null,
            'pages' => $v['pageCount'] ?? null, 'language' => Languages::normalize($v['language'] ?? null),
            'summary' => isset($v['description']) ? trim(html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '</p>'], "\n", $v['description'])))) : null,
            'subjects' => $subjects, 'url' => $v['infoLink'] ?? null,
            'covers' => $cover ? [$cover, preg_replace('/zoom=\d/', 'zoom=0', $cover)] : [],
            'cover_url' => $cover, 'source' => 'Google Books',
        ];
    }

    private function openLibrary(string $isbn): ?array
    {
        $res = Http::timeout(8)->acceptJson()->get('https://openlibrary.org/api/books', ['bibkeys' => 'ISBN:'.$isbn, 'format' => 'json', 'jscmd' => 'data']);
        if (! $res->successful()) {
            $this->notes['Open Library'] = 'error HTTP '.$res->status();
        }
        $v = $res->successful() ? $res->json('ISBN:'.$isbn) : null;
        if (! $v) {
            return $this->openLibraryEdition($isbn);
        }

        $w = isset($v['weight']) && preg_match('/([\d.,]+)\s*(g|gram|kg|oz|ounce|pound|lb)/i', $v['weight'], $m)
            ? (int) round((float) str_replace(',', '.', $m[1]) * ['g' => 1, 'gram' => 1, 'kg' => 1000, 'oz' => 28.35, 'ounce' => 28.35, 'pound' => 453.6, 'lb' => 453.6][strtolower($m[2])]) : null;
        $large = $v['cover']['large'] ?? $v['cover']['medium'] ?? null;

        return [
            'title' => $v['title'] ?? null, 'subtitle' => $v['subtitle'] ?? null,
            'authors' => collect($v['authors'] ?? [])->pluck('name')->filter()->values()->all(),
            'publisher' => $v['publishers'][0]['name'] ?? null, 'published' => $v['publish_date'] ?? null,
            'place' => $v['publish_places'][0]['name'] ?? null,
            'pages' => $v['number_of_pages'] ?? null, 'language' => null, 'summary' => null,
            'subjects' => collect($v['subjects'] ?? [])->pluck('name')->filter()->take(15)->values()->all(),
            'dewey' => $v['classifications']['dewey_decimal_class'][0] ?? null,
            'oclc' => $v['identifiers']['oclc'][0] ?? null, 'lccn' => $v['identifiers']['lccn'][0] ?? null,
            'weight_g' => $w, 'url' => $v['url'] ?? null,
            'covers' => array_values(array_filter([$large, $v['cover']['medium'] ?? null])),
            'cover_url' => $v['cover']['medium'] ?? null, 'source' => 'Open Library',
        ];
    }

    /** Segunda vía de Open Library: ficha de edición, con más cobertura que /api/books. */
    private function openLibraryEdition(string $isbn): ?array
    {
        $res = Http::timeout(8)->acceptJson()->get('https://openlibrary.org/isbn/'.$isbn.'.json');
        $v = $res->successful() ? $res->json() : null;
        if (! $v || empty($v['title'])) {
            return null;
        }
        $authors = [];
        foreach (array_slice($v['authors'] ?? [], 0, 3) as $a) {
            if (! empty($a['key'])) {
                $name = Http::timeout(8)->acceptJson()->get('https://openlibrary.org'.$a['key'].'.json')->json('name');
                if ($name) {
                    $authors[] = $name;
                }
            }
        }

        return [
            'title' => $v['title'], 'subtitle' => $v['subtitle'] ?? null, 'authors' => $authors,
            'publisher' => $v['publishers'][0] ?? null, 'published' => $v['publish_date'] ?? null,
            'pages' => $v['number_of_pages'] ?? null, 'language' => null, 'summary' => null,
            'cover_url' => ! empty($v['covers'][0]) ? 'https://covers.openlibrary.org/b/id/'.$v['covers'][0].'-M.jpg' : null, 'source' => 'Open Library',
        ];
    }

    public static function coverHostAllowed(string $url): bool
    {
        $p = parse_url($url);

        $host = strtolower($p['host'] ?? '');

        return ($p['scheme'] ?? '') === 'https' && (in_array($host, self::COVER_HOSTS, true) || str_ends_with($host, '.archive.org'));
    }

    /** Descarga una portada (hosts permitidos, redirecciones comprobadas una a una, máx. 3 MB). Devuelve [bytes, extensión] o null. */
    public static function downloadCover(string $url): ?array
    {
        for ($i = 0; $i < 4; $i++) {
            if (! self::coverHostAllowed($url)) {
                return null;
            }
            try {
                $res = Http::timeout(8)->withOptions(['allow_redirects' => false])->get($url);
            } catch (\Throwable) {
                return null;
            }
            if ($res->redirect() && ($loc = $res->header('Location'))) {
                $url = $loc;

                continue;
            }
            $body = $res->successful() ? $res->body() : '';
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][strtolower(explode(';', (string) $res->header('Content-Type'))[0])] ?? null;
            // Las portadas vacías de Open Library son GIF de 1 px: se descartan.
            if ($body === '' || strlen($body) > 3 * 1024 * 1024 || strlen($body) < 1500 || ! $ext || @getimagesizefromstring($body) === false) {
                return null;
            }

            return [$body, $ext];
        }

        return null;
    }
}
