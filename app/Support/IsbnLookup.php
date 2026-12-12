<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/**
 * Busca metadatos bibliográficos por ISBN en fuentes públicas. Los resultados son sugerencias:
 * nunca se guardan sin que el usuario los confirme en la vista previa.
 */
class IsbnLookup
{
    /** Hosts desde los que se permite descargar portadas. */
    public const COVER_HOSTS = ['books.google.com', 'covers.openlibrary.org', 'archive.org'];

    /** @return array<string, mixed>|null  Campos: title, subtitle, authors[], publisher, published, pages, language, summary, cover_url, source */
    public function find(string $isbn): ?array
    {
        foreach ([fn () => $this->googleBooks($isbn), fn () => $this->openLibrary($isbn)] as $source) {
            try {
                $r = $source();
            } catch (\Throwable) {
                $r = null; // una fuente caída no debe impedir probar la siguiente
            }
            if ($r && filled($r['title'] ?? null)) {
                return $r;
            }
        }

        return null;
    }

    private function googleBooks(string $isbn): ?array
    {
        $res = Http::timeout(8)->acceptJson()->get('https://www.googleapis.com/books/v1/volumes', array_filter(['q' => 'isbn:'.$isbn, 'maxResults' => 1, 'key' => config('services.google_books.key')]));
        $v = $res->successful() ? ($res->json('items.0.volumeInfo')) : null;
        if (! $v) {
            return null;
        }
        $cover = $v['imageLinks']['thumbnail'] ?? $v['imageLinks']['smallThumbnail'] ?? null;

        return [
            'title' => $v['title'] ?? null, 'subtitle' => $v['subtitle'] ?? null,
            'authors' => array_values($v['authors'] ?? []), 'publisher' => $v['publisher'] ?? null,
            'published' => isset($v['publishedDate']) ? substr($v['publishedDate'], 0, 10) : null,
            'pages' => $v['pageCount'] ?? null, 'language' => $v['language'] ?? null, 'summary' => $v['description'] ?? null,
            'cover_url' => $cover ? str_replace('http://', 'https://', $cover) : null, 'source' => 'Google Books',
        ];
    }

    private function openLibrary(string $isbn): ?array
    {
        $res = Http::timeout(8)->acceptJson()->get('https://openlibrary.org/api/books', ['bibkeys' => 'ISBN:'.$isbn, 'format' => 'json', 'jscmd' => 'data']);
        $v = $res->successful() ? $res->json('ISBN:'.$isbn) : null;
        if (! $v) {
            return null;
        }

        return [
            'title' => $v['title'] ?? null, 'subtitle' => $v['subtitle'] ?? null,
            'authors' => collect($v['authors'] ?? [])->pluck('name')->filter()->values()->all(),
            'publisher' => $v['publishers'][0]['name'] ?? null, 'published' => $v['publish_date'] ?? null,
            'pages' => $v['number_of_pages'] ?? null, 'language' => null, 'summary' => null,
            'cover_url' => $v['cover']['medium'] ?? null, 'source' => 'Open Library',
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
