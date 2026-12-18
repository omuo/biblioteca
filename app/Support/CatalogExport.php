<?php

namespace App\Support;

use App\Models\Contribution;
use App\Models\Library;
use App\Models\Location;
use Illuminate\Support\Facades\DB;
use ZipArchive;

/** ZIP de CSV relacionados por identificadores (UTF-8 con BOM, abre bien en Excel). No incluye imágenes. */
class CatalogExport
{
    /** @return string Ruta del ZIP temporal. */
    public static function build(Library $library, string $delimiter = ';'): string
    {
        $id = $library->id;
        $tables = [
            'obras.csv' => [['id', 'titulo', 'subtitulo', 'titulo_original', 'serie', 'volumen_serie', 'idioma', 'resumen', 'pendiente_de_catalogar', 'creada', 'tipo', 'issn', 'genero', 'idioma_original', 'primera_publicacion', 'dewey', 'cdu', 'pais', 'publico', 'premios', 'contenido'],
                fn () => $library->works()->orderBy('id')->get()->map(fn ($w) => [$w->id, $w->title, $w->subtitle, $w->original_title, $w->series, $w->series_volume, $w->language, $w->summary, $w->pending ? 1 : 0, $w->created_at, $w->kind, $w->issn, $w->genre, $w->original_language, $w->first_published, $w->dewey, $w->udc, $w->country, $w->audience, $w->awards, $w->contents])],
            'ediciones.csv' => [['id', 'obra_id', 'isbn', 'editorial', 'lugar', 'publicacion', 'numero_edicion', 'volumen', 'numero', 'escala', 'zona', 'hoja', 'formato', 'paginas', 'dimensiones', 'portada_url_origen', 'notas', 'ilustraciones', 'peso_g', 'impresion', 'deposito_legal', 'encuadernacion', 'oclc', 'lccn', 'url'],
                fn () => $library->editions()->orderBy('id')->get()->map(fn ($e) => [$e->id, $e->work_id, $e->isbn, $e->publisher, $e->place, $e->published, $e->edition_number, $e->volume, $e->issue_number, $e->scale, $e->area, $e->sheet_number, $e->format, $e->pages, $e->dimensions, $e->cover_url, $e->notes, $e->illustrations, $e->weight_g, $e->printing, $e->legal_deposit, $e->binding, $e->oclc, $e->lccn, $e->url])],
            'ejemplares.csv' => [['id', 'edicion_id', 'ubicacion_id', 'estado', 'disponibilidad', 'fecha_adquisicion', 'procedencia', 'notas', 'precio', 'moneda', 'signatura', 'inventario', 'codigo_barras', 'dedicatoria', 'forma_adquisicion', 'valor_actual'],
                fn () => $library->copies()->orderBy('id')->get()->map(fn ($c) => [$c->id, $c->edition_id, $c->location_id, $c->condition, $c->availability, $c->acquired_on?->format('Y-m-d'), $c->acquired_from, $c->notes, $c->price, $c->currency, $c->signature, $c->inventory_number, $c->barcode, $c->inscription, $c->acquisition_method, $c->current_value])],
            'personas.csv' => [['id', 'nombre'], fn () => $library->people()->orderBy('id')->get(['id', 'name'])->map(fn ($p) => [$p->id, $p->name])],
            'colaboraciones.csv' => [['obra_id', 'persona_id', 'funcion', 'orden'],
                fn () => Contribution::whereIn('work_id', $library->works()->select('id'))->orderBy('work_id')->orderBy('position')->get()->map(fn ($c) => [$c->work_id, $c->person_id, $c->role, $c->position])],
            'categorias.csv' => [['id', 'nombre'], fn () => $library->categories()->orderBy('id')->get(['id', 'name'])->map(fn ($c) => [$c->id, $c->name])],
            'obra_categoria.csv' => [['obra_id', 'categoria_id'],
                fn () => DB::table('category_work')->whereIn('work_id', $library->works()->select('id'))->get()->map(fn ($r) => [$r->work_id, $r->category_id])],
            'etiquetas.csv' => [['id', 'nombre'], fn () => $library->tags()->orderBy('id')->get(['id', 'name'])->map(fn ($t) => [$t->id, $t->name])],
            'obra_etiqueta.csv' => [['obra_id', 'etiqueta_id'],
                fn () => DB::table('tag_work')->whereIn('work_id', $library->works()->select('id'))->get()->map(fn ($r) => [$r->work_id, $r->tag_id])],
            'materias.csv' => [['id', 'termino', 'vocabulario', 'codigo', 'generico_id', 'nota'],
                fn () => $library->subjects()->orderBy('id')->get()->map(fn ($s) => [$s->id, $s->name, $s->scheme, $s->code, $s->parent_id, $s->note])],
            'obra_materia.csv' => [['obra_id', 'materia_id'],
                fn () => DB::table('subject_work')->whereIn('work_id', $library->works()->select('id'))->get()->map(fn ($r) => [$r->work_id, $r->subject_id])],
            'ubicaciones.csv' => [['id', 'padre_id', 'nombre', 'ruta_completa'],
                function () use ($id) {
                    $paths = Location::paths($id);

                    return Location::where('library_id', $id)->orderBy('id')->get()->map(fn ($l) => [$l->id, $l->parent_id, $l->name, $paths[$l->id] ?? $l->name]);
                }],
        ];

        $path = tempnam(sys_get_temp_dir(), 'bib');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        foreach ($tables as $name => [$header, $rows]) {
            $zip->addFromString($name, self::csv($header, $rows(), $delimiter));
        }
        $zip->addFromString('LEEME.txt', "Exportación de la biblioteca «{$library->name}» ({$id}) — ".now()->toDateTimeString()."\n\n".
            "Codificación UTF-8 con BOM; separador de campos: «{$delimiter}».\n".
            "Los ficheros se relacionan por identificadores: ediciones.obra_id → obras.id, ejemplares.edicion_id → ediciones.id, ejemplares.ubicacion_id → ubicaciones.id, colaboraciones.* → obras/personas.\n".
            "No se incluyen las imágenes de portada. Las celdas que empiezan por = + - @ llevan un apóstrofo delante para que Excel no las interprete como fórmulas.\n");
        $zip->close();

        return $path;
    }

    private static function csv(array $header, iterable $rows, string $delimiter): string
    {
        $h = fopen('php://temp', 'r+');
        fwrite($h, "\xEF\xBB\xBF");
        fputcsv($h, $header, $delimiter, '"', '');
        foreach ($rows as $row) {
            fputcsv($h, array_map(self::cell(...), is_array($row) ? $row : (array) $row), $delimiter, '"', '');
        }
        rewind($h);
        $out = stream_get_contents($h);
        fclose($h);

        return $out;
    }

    private static function cell(mixed $v): string
    {
        $s = (string) ($v ?? '');

        // Evita la inyección de fórmulas al abrir el CSV en una hoja de cálculo.
        return $s !== '' && strpbrk($s[0], "=+-@\t\r") !== false && ! is_numeric($s) ? "'".$s : $s;
    }
}
