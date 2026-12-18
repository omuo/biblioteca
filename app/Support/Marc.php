<?php

namespace App\Support;

use App\Models\Edition;
use App\Models\Library;
use App\Models\Work;

/**
 * Convierte fichas del catálogo a registros MARC 21 bibliográficos (un registro por edición).
 * Un registro es una lista de campos: ['tag' => '245', 'ind' => '10', 'subs' => [['a', 'Título'], ...]]
 * o, para campos de control (001-009), ['tag' => '001', 'value' => '...'].
 */
class Marc
{
    private const RELATORS = ['author' => 'autor', 'translator' => 'traductor', 'prologue' => 'prologuista', 'compiler' => 'compilador', 'cover_designer' => 'diseñador de cubierta', 'narrator' => 'narrador', 'illustrator' => 'ilustrador', 'editor' => 'editor literario', 'photographer' => 'fotógrafo', 'other' => 'colaborador'];

    private const SUBJECT_SOURCES = ['unesco' => 'unesco', 'bne' => 'bne', 'thema' => 'thema'];

    /** @return list<array> Campos del registro (sin cabecera). */
    public static function fields(Library $library, Work $work, ?Edition $edition): array
    {
        $work->loadMissing(['contributions.person', 'subjects', 'tags']);
        $kind = $work->kind;
        $f = [];
        $add = function (string $tag, string $ind, array $subs) use (&$f) {
            $subs = array_values(array_filter($subs, fn ($s) => isset($s[1]) && trim((string) $s[1]) !== ''));
            if ($subs) {
                $f[] = ['tag' => $tag, 'ind' => $ind, 'subs' => array_map(fn ($s) => [$s[0], trim((string) $s[1])], $subs)];
            }
        };

        $year = $edition && preg_match('/\d{4}/', (string) $edition->published, $m) ? $m[0] : null;
        $lang = self::langCode($work->language);
        $f[] = ['tag' => '001', 'value' => 'L'.$library->id.'-'.($edition ? 'E'.$edition->id : 'W'.$work->id)];
        $f[] = ['tag' => '005', 'value' => ($edition?->updated_at ?? $work->updated_at ?? now())->format('YmdHis').'.0'];
        $f[] = ['tag' => '008', 'value' => now()->format('ymd').($year ? 's'.$year.'    ' : 'n        ').'xx '.str_repeat(' ', 17).($lang ?? '   ').' d'];

        $add('020', '  ', [['a', $edition?->isbn]]);
        $add('010', '  ', [['a', $edition?->lccn]]);
        $add('022', '  ', [['a', $work->issn]]);
        $add('035', '  ', [['a', $edition?->oclc ? '(OCoLC)'.$edition->oclc : null]]);
        $add('041', '  ', [['a', $lang], ['h', self::langCode($work->original_language)]]);
        $add('080', '  ', [['a', $work->udc]]);
        $add('082', '04', [['a', $work->dewey]]);

        $people = $work->contributions->values();
        $authors = $people->where('role', 'author')->values();
        $main = $authors->first();
        if ($main) {
            $add('100', '1 ', [['a', $main->person->name], ['e', self::RELATORS['author']]]);
        }
        foreach ($people->reject(fn ($c) => $main && $c->id === $main->id) as $c) {
            $add('700', '1 ', [['a', $c->person->name], ['e', self::RELATORS[$c->role] ?? 'colaborador']]);
        }

        if ($work->original_title) {
            $main ? $add('240', '10', [['a', $work->original_title]]) : $add('246', '1 ', [['i', 'Título original:'], ['a', $work->original_title]]);
        }
        $credit = $authors->pluck('person.name')->implode(', ');
        $title = [['a', $work->title.($work->subtitle ? ' :' : ($credit ? ' /' : ''))]];
        if ($work->subtitle) {
            $title[] = ['b', $work->subtitle.($credit ? ' /' : '')];
        }
        $title[] = ['c', $credit];
        $add('245', ($main ? '1' : '0').'0', $title);

        $add('250', '  ', [['a', $edition?->edition_number]]);
        if ($kind === 'map') {
            $add('255', '  ', [['a', $edition?->scale ? 'Escala '.$edition->scaleLabel() : null]]);
        }
        $add('264', ' 1', [['a', $edition?->place], ['b', $edition?->publisher], ['c', $edition?->published]]);
        $pages = $edition?->pages ? $edition->pages.' p.' : null;
        $add('300', '  ', [['a', $pages], ['b', $edition?->illustrations], ['c', $edition?->dimensions]]);
        if ($edition && ($edition->volume || $edition->issue_number)) {
            $add('362', '0 ', [['a', trim(($edition->volume ? 'Vol. '.$edition->volume : '').($edition->volume && $edition->issue_number ? ', ' : '').($edition->issue_number ? 'n.º '.$edition->issue_number : ''))]]);
        }
        $add('490', '0 ', [['a', $work->series], ['v', $work->series_volume]]);

        $notes = array_filter([
            $edition?->printing ? 'Impresión: '.$edition->printing : null,
            $edition?->legal_deposit ? 'Depósito legal: '.$edition->legal_deposit : null,
            $edition?->weight_g ? 'Peso: '.$edition->weight_g.' g' : null,
            $edition?->area ? 'Zona: '.$edition->area : null,
            $edition?->sheet_number ? 'Hoja: '.$edition->sheet_number : null,
            $work->country ? 'País de origen: '.$work->country : null,
            $edition?->binding ? 'Encuadernación: '.$edition->binding : null,
            $work->first_published ? 'Primera publicación: '.$work->first_published : null,
            $edition?->format ? 'Formato: '.$edition->format : null,
            $edition?->notes,
        ]);
        foreach ($notes as $n) {
            $add('500', '  ', [['a', $n]]);
        }
        $add('505', '0 ', [['a', $work->contents]]);
        $add('520', '  ', [['a', $work->summary]]);
        $add('521', '  ', [['a', $work->audience]]);
        $add('586', '  ', [['a', $work->awards]]);
        $add('856', '40', [['u', $edition?->url]]);

        foreach ($work->subjects as $s) {
            $src = self::SUBJECT_SOURCES[$s->scheme] ?? null;
            if ($s->scheme === 'lcsh') {
                $add('650', ' 0', [['a', $s->name], ['0', $s->code]]);
            } elseif ($src) {
                $add('650', ' 7', [['a', $s->name], ['2', $src], ['0', $s->code]]);
            } else {
                $add('650', ' 4', [['a', $s->name], ['0', $s->code]]);
            }
        }
        $add('655', ' 4', [['a', $work->genre]]);
        foreach ($work->tags as $t) {
            $add('653', '  ', [['a', $t->name]]);
        }

        foreach ($edition?->copies()->with('location')->get() ?? [] as $c) {
            $add('541', '  ', [['a', $c->acquired_from], ['c', $c->acquisition_method ? __('catalog.methods.'.$c->acquisition_method) : null], ['d', $c->acquired_on?->format('Y-m-d')], ['h', $c->price !== null ? number_format((float) $c->price, 2, '.', '').' '.($c->currency ?: 'EUR') : null]]);
            $add('852', '  ', [['a', $library->name], ['b', $c->location_id ? $c->location?->name : null], ['h', $c->signature], ['p', $c->barcode ?: $c->inventory_number], ['z', $c->inscription]]);
        }

        return $f;
    }

    /** Un registro por edición; una obra sin ediciones genera un registro con los datos de la obra. */
    public static function recordsFor(Library $library, Work $work): array
    {
        $work->loadMissing('editions');
        $editions = $work->editions;
        if ($editions->isEmpty()) {
            return [['work' => $work, 'fields' => self::fields($library, $work, null)]];
        }

        return $editions->map(fn ($e) => ['work' => $work, 'fields' => self::fields($library, $work, $e)])->all();
    }

    public static function leader(Work $work, int $length = 0, int $base = 0): string
    {
        $type = $work->kind === 'map' ? 'e' : 'a';
        $level = $work->kind === 'magazine' ? 's' : 'm';

        // 5 longitud · 5 estado (n) · 6 tipo · 7 nivel · 8 control · 9 Unicode (a) · 10-11 · 12-16 base · 17 nivel · 18 ISBD (i) · 19 · 20-23
        return sprintf('%05d', $length).'n'.$type.$level.' a22'.sprintf('%05d', $base).' i 4500';
    }

    public static function xml(iterable $records): string
    {
        return self::xmlHeader().self::xmlBody($records).'</collection>'."\n";
    }

    public static function xmlHeader(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<collection xmlns="http://www.loc.gov/MARC21/slim">'."\n";
    }

    public static function xmlBody(iterable $records): string
    {
        $out = '';
        foreach ($records as $r) {
            $out .= self::recordXml($r['work'], $r['fields']);
        }

        return $out;
    }

    private static function recordXml(Work $work, array $fields): string
    {
        $x = fn (string $s) => htmlspecialchars(self::clean($s), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $out = "  <record>\n    <leader>".self::leader($work, 0, 0)."</leader>\n";
        foreach ($fields as $f) {
            if (isset($f['value'])) {
                $out .= '    <controlfield tag="'.$f['tag'].'">'.$x($f['value'])."</controlfield>\n";

                continue;
            }
            $out .= '    <datafield tag="'.$f['tag'].'" ind1="'.$x($f['ind'][0]).'" ind2="'.$x($f['ind'][1])."\">\n";
            foreach ($f['subs'] as [$code, $val]) {
                $out .= '      <subfield code="'.$code.'">'.$x($val)."</subfield>\n";
            }
            $out .= "    </datafield>\n";
        }

        return $out."  </record>\n";
    }

    /** Registro en ISO 2709 (.mrc), codificado en UTF-8. */
    public static function iso2709(Work $work, array $fields): string
    {
        $directory = '';
        $data = '';
        foreach ($fields as $f) {
            if (isset($f['value'])) {
                $body = self::clean($f['value']);
            } else {
                $body = $f['ind'];
                foreach ($f['subs'] as [$code, $val]) {
                    $body .= "\x1F".$code.self::clean($val);
                }
            }
            $body .= "\x1E";
            // Longitudes y posiciones en bytes (UTF-8), como exige ISO 2709.
            $directory .= $f['tag'].sprintf('%04d', strlen($body)).sprintf('%05d', strlen($data));
            $data .= $body;
        }
        $base = 24 + strlen($directory) + 1;
        $length = $base + strlen($data) + 1;

        return self::leader($work, $length, $base).$directory."\x1E".$data."\x1D";
    }

    public static function mrc(iterable $records): string
    {
        $out = '';
        foreach ($records as $r) {
            $out .= self::iso2709($r['work'], $r['fields']);
        }

        return $out;
    }

    /** Quita caracteres de control (incluidos los separadores MARC) del texto. */
    private static function clean(string $s): string
    {
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', ' ', $s);
    }

    /** Códigos MARC de idioma (3 letras, ISO 639-2/B) para los más comunes; si ya son de 3 letras se respetan. */
    public static function langCode(?string $lang): ?string
    {
        $l = mb_strtolower(trim((string) $lang));
        if ($l === '') {
            return null;
        }
        $map = ['es' => 'spa', 'español' => 'spa', 'castellano' => 'spa', 'en' => 'eng', 'inglés' => 'eng', 'ingles' => 'eng', 'english' => 'eng',
            'fr' => 'fre', 'francés' => 'fre', 'frances' => 'fre', 'de' => 'ger', 'alemán' => 'ger', 'aleman' => 'ger', 'it' => 'ita', 'italiano' => 'ita',
            'pt' => 'por', 'portugués' => 'por', 'portugues' => 'por', 'ca' => 'cat', 'catalán' => 'cat', 'catalan' => 'cat', 'gl' => 'glg', 'gallego' => 'glg',
            'eu' => 'baq', 'euskera' => 'baq', 'la' => 'lat', 'latín' => 'lat', 'latin' => 'lat', 'ru' => 'rus', 'ruso' => 'rus', 'ja' => 'jpn', 'zh' => 'chi', 'ar' => 'ara', 'el' => 'gre', 'nl' => 'dut'];

        return $map[$l] ?? (preg_match('/^[a-z]{3}$/', $l) ? $l : null);
    }
}
