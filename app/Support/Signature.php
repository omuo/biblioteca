<?php

namespace App\Support;

use App\Models\Work;

/**
 * Signatura topográfica al estilo de las bibliotecas españolas:
 * CDU + 3 primeras letras del apellido del autor (mayúsculas) + 3 primeras letras del título sin artículo inicial (minúsculas).
 * Ejemplo: «94(460) CAÑ mil». Solo es una propuesta: el usuario puede editarla.
 */
class Signature
{
    /** Artículos iniciales que no cuentan para ordenar el título. */
    private const ARTICLES = ['el', 'la', 'los', 'las', 'lo', 'un', 'una', 'unos', 'unas', 'the', 'a', 'an', 'l', 'le', 'les', 'il', 'der', 'die', 'das'];

    /** Partículas de apellido que se saltan cuando el nombre viene como «Nombre de Apellido». */
    private const PARTICLES = ['de', 'del', 'la', 'las', 'los', 'van', 'von', 'der', 'da', 'di', 'y'];

    public static function forWork(Work $work, ?string $classification = null): string
    {
        $work->loadMissing('contributions.person');
        $c = $work->contributions;
        $main = ($c->firstWhere('role', 'author') ?? $c->first())?->person?->name;

        return self::build($classification ?? ($work->udc ?: $work->dewey), $main, $work->title);
    }

    public static function build(?string $classification, ?string $author, ?string $title): string
    {
        $parts = [trim((string) $classification)];
        $parts[] = mb_strtoupper(self::letters(self::surname((string) $author)));
        $parts[] = mb_strtolower(self::letters(self::withoutArticle((string) $title)));

        return implode(' ', array_filter($parts, fn ($p) => $p !== ''));
    }

    /** Apellido: «Cervantes Saavedra, Miguel de» → Cervantes; «Miguel de Cervantes» → Cervantes. */
    public static function surname(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return '';
        }
        if (str_contains($name, ',')) {
            return trim(explode(',', $name)[0]);
        }
        $words = preg_split('/\s+/u', $name);
        $last = array_pop($words);
        // «Gabriel García Márquez» → «García Márquez» no se distingue de un nombre compuesto: se usa la última palabra.
        while ($words && in_array(mb_strtolower($last), self::PARTICLES, true)) {
            $last = array_pop($words);
        }

        return $last;
    }

    public static function withoutArticle(string $title): string
    {
        $title = trim(preg_replace('/^[^\p{L}\p{N}]+/u', '', $title));
        if (preg_match('/^(\p{L}+)(?:\'|’|\s+)(.+)$/su', $title, $m) && in_array(mb_strtolower($m[1]), self::ARTICLES, true)) {
            return trim($m[2]);
        }

        return $title;
    }

    /** Primeras 3 letras (conserva tildes y la ñ). */
    private static function letters(string $s): string
    {
        return mb_substr(preg_replace('/[^\p{L}]/u', '', $s), 0, 3);
    }
}
