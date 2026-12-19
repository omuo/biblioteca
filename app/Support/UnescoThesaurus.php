<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/**
 * Cliente del Tesauro de la UNESCO (Skosmos, API REST pública), por defecto en español.
 * Documentación: https://vocabularies.unesco.org/rest/v1/ · Interfaz: https://vocabularies.unesco.org/unesco/es/
 */
class UnescoThesaurus
{
    public const API = 'https://vocabularies.unesco.org/rest/v1';

    public const BASE_URI = 'http://vocabularies.unesco.org/thesaurus/';

    /** @return list<array{uri: string, code: string, label: string, alt: ?string}> */
    public static function search(string $query, string $lang = 'es', int $max = 12): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 2) {
            return [];
        }
        $res = Http::timeout(8)->acceptJson()->get(self::API.'/search', [
            'query' => $query.'*', 'lang' => $lang, 'vocab' => 'unesco', 'maxhits' => $max * 2,
        ])->throw()->json('results', []);

        $out = [];
        foreach ($res as $r) {
            $uri = (string) ($r['uri'] ?? '');
            if (! self::valid($uri) || isset($out[$uri]) || ! filled($r['prefLabel'] ?? null)) {
                continue;
            }
            $out[$uri] = ['uri' => $uri, 'code' => self::code($uri), 'label' => (string) $r['prefLabel'], 'alt' => $r['matchedPrefLabel'] ?? null];
        }

        return array_slice(array_values($out), 0, $max);
    }

    /**
     * Cadena de términos de la raíz al término («Humanidades» → «Enseñanza de la historia»), siguiendo el primer término genérico.
     *
     * @return list<array{uri: string, code: string, label: string}>
     */
    public static function chain(string $uri, string $lang = 'es'): array
    {
        if (! self::valid($uri)) {
            return [];
        }
        $map = Http::timeout(8)->acceptJson()->get(self::API.'/unesco/broaderTransitive', ['uri' => $uri, 'lang' => $lang])
            ->throw()->json('broaderTransitive', []);

        $chain = [];
        $cur = $uri;
        for ($i = 0; $i < 12 && isset($map[$cur]) && filled($map[$cur]['prefLabel'] ?? null); $i++) {
            array_unshift($chain, ['uri' => $cur, 'code' => self::code($cur), 'label' => (string) $map[$cur]['prefLabel']]);
            $cur = $map[$cur]['broader'][0] ?? null;
            if (! $cur) {
                break;
            }
        }

        return $chain;
    }

    public static function valid(string $uri): bool
    {
        return (bool) preg_match('~^https?://vocabularies\.unesco\.org/thesaurus/[A-Za-z0-9.]+$~', $uri);
    }

    /** «concept9854», «mt3.25»: identificador corto del término dentro del tesauro. */
    public static function code(string $uri): string
    {
        return substr($uri, strrpos($uri, '/') + 1);
    }

    public static function uri(string $code): string
    {
        return self::BASE_URI.$code;
    }
}
