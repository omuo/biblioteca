<?php

namespace App\Support;

/**
 * Idiomas: internamente se guardan como código ISO 639-1 de 2 letras («es», «en»);
 * en pantalla se muestra el nombre y solo al exportar MARC se convierte a 3 letras (ISO 639-2/B).
 */
class Languages
{
    /** código 639-1 => [nombre en español, nombre en inglés, código MARC de 3 letras] */
    public const LIST = [
        'es' => ['Español', 'Spanish', 'spa'], 'en' => ['Inglés', 'English', 'eng'], 'fr' => ['Francés', 'French', 'fre'],
        'de' => ['Alemán', 'German', 'ger'], 'it' => ['Italiano', 'Italian', 'ita'], 'pt' => ['Portugués', 'Portuguese', 'por'],
        'ca' => ['Catalán', 'Catalan', 'cat'], 'gl' => ['Gallego', 'Galician', 'glg'], 'eu' => ['Euskera', 'Basque', 'baq'],
        'oc' => ['Occitano', 'Occitan', 'oci'], 'la' => ['Latín', 'Latin', 'lat'], 'el' => ['Griego', 'Greek', 'gre'],
        'nl' => ['Neerlandés', 'Dutch', 'dut'], 'ru' => ['Ruso', 'Russian', 'rus'], 'pl' => ['Polaco', 'Polish', 'pol'],
        'sv' => ['Sueco', 'Swedish', 'swe'], 'da' => ['Danés', 'Danish', 'dan'], 'no' => ['Noruego', 'Norwegian', 'nor'],
        'fi' => ['Finés', 'Finnish', 'fin'], 'is' => ['Islandés', 'Icelandic', 'ice'], 'ga' => ['Irlandés', 'Irish', 'gle'],
        'cy' => ['Galés', 'Welsh', 'wel'], 'cs' => ['Checo', 'Czech', 'cze'], 'sk' => ['Eslovaco', 'Slovak', 'slo'],
        'hu' => ['Húngaro', 'Hungarian', 'hun'], 'ro' => ['Rumano', 'Romanian', 'rum'], 'bg' => ['Búlgaro', 'Bulgarian', 'bul'],
        'uk' => ['Ucraniano', 'Ukrainian', 'ukr'], 'sr' => ['Serbio', 'Serbian', 'srp'], 'hr' => ['Croata', 'Croatian', 'hrv'],
        'sl' => ['Esloveno', 'Slovenian', 'slv'], 'lt' => ['Lituano', 'Lithuanian', 'lit'], 'lv' => ['Letón', 'Latvian', 'lav'],
        'et' => ['Estonio', 'Estonian', 'est'], 'sq' => ['Albanés', 'Albanian', 'alb'], 'hy' => ['Armenio', 'Armenian', 'arm'],
        'ka' => ['Georgiano', 'Georgian', 'geo'], 'tr' => ['Turco', 'Turkish', 'tur'], 'ar' => ['Árabe', 'Arabic', 'ara'],
        'he' => ['Hebreo', 'Hebrew', 'heb'], 'fa' => ['Persa', 'Persian', 'per'], 'hi' => ['Hindi', 'Hindi', 'hin'],
        'bn' => ['Bengalí', 'Bengali', 'ben'], 'zh' => ['Chino', 'Chinese', 'chi'], 'ja' => ['Japonés', 'Japanese', 'jpn'],
        'ko' => ['Coreano', 'Korean', 'kor'], 'th' => ['Tailandés', 'Thai', 'tha'], 'vi' => ['Vietnamita', 'Vietnamese', 'vie'],
        'id' => ['Indonesio', 'Indonesian', 'ind'], 'ms' => ['Malayo', 'Malay', 'may'], 'sw' => ['Suajili', 'Swahili', 'swa'],
        'af' => ['Afrikáans', 'Afrikaans', 'afr'], 'mul' => ['Varios idiomas', 'Multiple languages', 'mul'],
    ];

    /** Códigos de 3 letras alternativos (ISO 639-2/T y otros) hacia el de 2. */
    private const ALIASES = [
        'fra' => 'fr', 'deu' => 'de', 'zho' => 'zh', 'ell' => 'el', 'nld' => 'nl', 'eus' => 'eu', 'ces' => 'cs', 'slk' => 'sk',
        'ron' => 'ro', 'fas' => 'fa', 'isl' => 'is', 'cym' => 'cy', 'sqi' => 'sq', 'hye' => 'hy', 'kat' => 'ka', 'msa' => 'ms',
        'cas' => 'es', 'castellano' => 'es', 'norwegian' => 'no', 'nob' => 'no', 'nno' => 'no', 'mol' => 'ro', 'scc' => 'sr', 'scr' => 'hr',
    ];

    /** Devuelve el código de 2 letras si el valor (código de 2/3 letras o nombre) se reconoce; si no, el texto en minúsculas; null si está vacío. */
    public static function normalize(?string $value): ?string
    {
        $v = mb_strtolower(trim((string) $value));
        if ($v === '') {
            return null;
        }
        if (isset(self::LIST[$v])) {
            return $v;
        }
        foreach (self::LIST as $code => [$es, $en, $marc]) {
            if ($v === $marc || $v === mb_strtolower($es) || $v === mb_strtolower($en) || $v === self::fold($es)) {
                return $code;
            }
        }
        $v = strtr($v, ['_' => '-']);
        if (isset(self::ALIASES[$v])) {
            return self::ALIASES[$v];
        }
        // «es-ES», «en_US»: se queda con el idioma.
        if (preg_match('/^([a-z]{2})-[a-z0-9]+$/', $v, $m) && isset(self::LIST[$m[1]])) {
            return $m[1];
        }

        return mb_substr($v, 0, 10);
    }

    public static function name(?string $code, ?string $locale = null): ?string
    {
        $code = self::normalize($code);
        if ($code === null) {
            return null;
        }
        $row = self::LIST[$code] ?? null;

        return $row ? $row[($locale ?? app()->getLocale()) === 'en' ? 1 : 0] : $code;
    }

    /** Código MARC de 3 letras; un código de 3 letras desconocido se respeta. */
    public static function marc(?string $value): ?string
    {
        $code = self::normalize($value);

        return $code === null ? null : (self::LIST[$code][2] ?? (preg_match('/^[a-z]{3}$/', $code) ? $code : null));
    }

    /** Para los desplegables: código => nombre, ordenado por nombre, con el valor actual si no está en la lista. */
    public static function options(?string $current = null, ?string $locale = null): array
    {
        $i = ($locale ?? app()->getLocale()) === 'en' ? 1 : 0;
        $out = array_map(fn ($r) => $r[$i], self::LIST);
        uasort($out, fn ($a, $b) => strcmp(self::fold($a), self::fold($b)));
        $cur = self::normalize($current);
        if ($cur !== null && ! isset($out[$cur])) {
            $out = [$cur => $cur] + $out;
        }

        return $out;
    }

    private static function fold(string $s): string
    {
        return mb_strtolower(strtr($s, ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'Ñ' => 'N']));
    }
}
