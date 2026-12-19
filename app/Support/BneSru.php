<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/**
 * Consulta el catálogo de la Biblioteca Nacional de España por SRU 1.2 (MARCXML).
 * Los resultados son sugerencias: nunca se guardan sin confirmación del usuario.
 *
 * @see https://bne.es/en/profiles/librarians/record-supply/descarga-sru
 */
class BneSru
{
    public const ENDPOINT = 'https://catalogo.bne.es/view/sru/34BNE_INST';

    /** @return array<string, mixed>|null */
    public function byIsbn(string $isbn): ?array
    {
        return $this->query('alma.isbn="'.$this->cql($isbn).'"', 1)[0] ?? null;
    }

    /** @return list<array<string, mixed>> */
    public function search(?string $title, ?string $author, int $max = 10): array
    {
        $parts = [];
        if (filled($title)) {
            $parts[] = 'alma.title="'.$this->cql($title).'"';
        }
        if (filled($author)) {
            $parts[] = 'alma.creator="'.$this->cql($author).'"';
        }

        return $parts ? $this->query(implode(' and ', $parts), $max) : [];
    }

    /** Escapa lo que CQL trata como especial dentro de comillas. */
    private function cql(string $v): string
    {
        return trim(str_replace(['\\', '"', '*', '?', '^'], ['\\\\', '\\"', '\\*', '\\?', '\\^'], $v));
    }

    /** @return list<array<string, mixed>> */
    private function query(string $cql, int $max): array
    {
        $res = Http::timeout(10)->get(self::ENDPOINT, [
            'version' => '1.2', 'operation' => 'searchRetrieve', 'query' => $cql,
            'recordSchema' => 'marcxml', 'startRecord' => 1, 'maximumRecords' => $max,
        ]);
        if (! $res->successful()) {
            throw new \RuntimeException('HTTP '.$res->status());
        }

        return self::parse($res->body());
    }

    /** @return list<array<string, mixed>> */
    public static function parse(string $xml, string $source = 'BNE'): array
    {
        $dom = new \DOMDocument;
        $prev = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (! $ok) {
            return [];
        }
        $xp = new \DOMXPath($dom);
        $out = [];
        foreach ($xp->query('//*[local-name()="record"][*[local-name()="datafield"] or *[local-name()="leader"]]') as $rec) {
            $r = self::fromMarc($xp, $rec, $source);
            if (filled($r['title'])) {
                $out[] = $r;
            }
        }

        return $out;
    }

    /** @return list<string> */
    private static function subs(\DOMXPath $xp, \DOMNode $rec, string $tag, string $code): array
    {
        $vals = [];
        foreach ($xp->query('*[local-name()="datafield"][@tag="'.$tag.'"]/*[local-name()="subfield"][@code="'.$code.'"]', $rec) as $n) {
            $vals[] = trim($n->textContent);
        }

        return $vals;
    }

    private static function clean(?string $v): ?string
    {
        $v = trim((string) $v);
        $v = trim(preg_replace('/\s*[\/:;,=]\s*$/u', '', $v));

        return $v === '' ? null : $v;
    }

    /** «Cervantes Saavedra, Miguel de» → «Miguel de Cervantes Saavedra». */
    private static function name(string $v): string
    {
        $v = rtrim(trim($v), ' ,.');
        if (str_contains($v, ',')) {
            [$last, $first] = array_map('trim', explode(',', $v, 2));
            $v = trim($first.' '.$last);
        }

        return $v;
    }

    private static function control(\DOMXPath $xp, \DOMNode $rec, string $tag): ?string
    {
        $n = $xp->query('*[local-name()="controlfield"][@tag="'.$tag.'"]', $rec)->item(0);

        return $n ? $n->textContent : null;
    }

    /** @return array<string, mixed> */
    private static function fromMarc(\DOMXPath $xp, \DOMNode $rec, string $source): array
    {
        $authors = [];
        $authorSort = [];
        foreach (['100', '110', '700', '710'] as $tag) {
            foreach (self::subs($xp, $rec, $tag, 'a') as $a) {
                $authors[] = self::name($a);
                $authorSort[] = rtrim(trim($a), ' ,.');
            }
        }
        // Algunos registros no traen punto de acceso: se recurre a la mención de responsabilidad (245 $c).
        if (! array_filter($authors) && ($resp = self::subs($xp, $rec, '245', 'c')[0] ?? null)) {
            $resp = preg_replace('/^\s*(por|by|de)\s+/iu', '', rtrim($resp, ' .;/'));
            foreach (preg_split('/\s*(?:,|;|\sy\s|\se\s|\sand\s|&)\s*/iu', $resp) as $a) {
                if (($a = trim($a)) !== '' && mb_strlen($a) < 80) {
                    $authors[] = $a;
                }
            }
        }
        $publisher = self::subs($xp, $rec, '264', 'b')[0] ?? self::subs($xp, $rec, '260', 'b')[0] ?? null;
        $date = self::subs($xp, $rec, '264', 'c')[0] ?? self::subs($xp, $rec, '260', 'c')[0] ?? null;
        $f008 = (string) self::control($xp, $rec, '008');
        if (! preg_match('/\b(1\d{3}|20\d{2})\b/', (string) $date) && preg_match('/^\d{6}[a-z](\d{4})/', $f008, $m)) {
            $date = $m[1];
        }
        $pages = self::subs($xp, $rec, '300', 'a')[0] ?? null;
        $lang = self::subs($xp, $rec, '041', 'a')[0] ?? (strlen($f008) >= 38 ? trim(substr($f008, 35, 3)) : null);
        $isbn = self::subs($xp, $rec, '020', 'a')[0] ?? null;
        $subjects = [];
        foreach (['600', '650', '651', '653'] as $tag) {
            foreach (self::subs($xp, $rec, $tag, 'a') as $a) {
                $subjects[] = mb_substr(rtrim(trim($a), ' .,;:'), 0, 200);
            }
        }
        // La clasificación Dewey suele venir con barras de segmentación: «863/.64».
        $dewey = self::subs($xp, $rec, '082', 'a')[0] ?? null;
        $udc = self::subs($xp, $rec, '080', 'a')[0] ?? null;
        $oclc = collect(self::subs($xp, $rec, '035', 'a'))->first(fn ($v) => str_contains($v, 'OCoLC'));
        $contents = implode("\n", self::subs($xp, $rec, '505', 'a'));
        $url = collect(self::subs($xp, $rec, '856', 'u'))->first(fn ($u) => preg_match('#^https?://#i', $u));

        return [
            'title' => self::clean(self::subs($xp, $rec, '245', 'a')[0] ?? null),
            'subtitle' => self::clean(self::subs($xp, $rec, '245', 'b')[0] ?? null),
            'original_title' => self::clean(self::subs($xp, $rec, '240', 'a')[0] ?? null),
            'authors' => array_values(array_unique(array_filter($authors))),
            'author_sort' => array_values(array_filter($authorSort)),
            'publisher' => self::clean($publisher),
            'published' => preg_match('/\b(1\d{3}|20\d{2})\b/', (string) $date, $m) ? $m[1] : null,
            'pages' => preg_match('/\b(\d{1,5})\b/', (string) $pages, $m) ? (int) $m[1] : null,
            'language' => $lang ? Languages::normalize(substr($lang, 0, 3)) : null,
            'summary' => self::subs($xp, $rec, '520', 'a')[0] ?? null,
            'contents' => $contents !== '' ? mb_substr($contents, 0, 10000) : null,
            'isbn' => $isbn ? Isbn::clean($isbn) : null,
            'cover_url' => null,
            'source' => $source,
            'subjects' => array_slice(array_values(array_unique(array_filter($subjects))), 0, 15),
            'dewey' => $dewey ? mb_substr(str_replace('/', '', trim($dewey)), 0, 40) : null,
            'udc' => $udc ? mb_substr(trim($udc), 0, 60) : null,
            'genre' => self::clean(mb_substr(self::subs($xp, $rec, '655', 'a')[0] ?? '', 0, 100)),
            'place' => self::clean(self::subs($xp, $rec, '264', 'a')[0] ?? self::subs($xp, $rec, '260', 'a')[0] ?? null),
            'edition_number' => self::clean(self::subs($xp, $rec, '250', 'a')[0] ?? null),
            'illustrations' => self::clean(self::subs($xp, $rec, '300', 'b')[0] ?? null),
            'dimensions' => self::clean(self::subs($xp, $rec, '300', 'c')[0] ?? null),
            'series' => self::clean(self::subs($xp, $rec, '490', 'a')[0] ?? self::subs($xp, $rec, '830', 'a')[0] ?? null),
            'legal_deposit' => self::clean(self::subs($xp, $rec, '017', 'a')[0] ?? null),
            'oclc' => $oclc ? preg_replace('/\D+/', '', $oclc) ?: null : null,
            'binding' => self::clean(self::subs($xp, $rec, '020', 'q')[0] ?? null),
            'url' => $url,
            'notes' => self::clean(mb_substr(self::subs($xp, $rec, '500', 'a')[0] ?? '', 0, 500)),
        ];
    }
}
