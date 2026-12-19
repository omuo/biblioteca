<?php

namespace App\Http\Controllers;

use App\Models\Edition;
use App\Models\Library;
use App\Models\Location;
use App\Models\Subject;
use App\Models\Work;
use App\Support\Audit;
use App\Support\BneSru;
use App\Support\Isbn;
use App\Support\Languages;
use App\Support\IsbnLookup;
use App\Support\Signature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Alta de libros por ISBN: escribir, escanear o pegar una lista → vista previa → confirmar. */
class ImportController extends CatalogController
{
    private const MAX_PER_BATCH = 25;

    private const MAX_MARC_RECORDS = 200;

    public function form(Library $library)
    {
        $this->canEdit($library);

        return view('catalog.import', ['library' => $library, 'max' => self::MAX_PER_BATCH]);
    }

    /** Búsqueda por título y autor en BNE y Google Books; cada resultado lleva al formulario de alta ya rellenado. */
    public function search(Request $request, Library $library, IsbnLookup $lookup)
    {
        $this->canEdit($library);
        $v = $request->validate(['title' => ['nullable', 'string', 'max:200'], 'author' => ['nullable', 'string', 'max:200']]);
        $searched = filled($v['title'] ?? null) || filled($v['author'] ?? null);
        $results = $searched ? $lookup->search($v['title'] ?? null, $v['author'] ?? null) : [];

        return view('catalog.search', ['library' => $library, 'results' => $results, 'notes' => $lookup->notes, 'searched' => $searched,
            'title' => $v['title'] ?? '', 'author' => $v['author'] ?? '']);
    }

    public function preview(Request $request, Library $library, IsbnLookup $lookup)
    {
        $this->canEdit($library);
        $data = $request->validate(['isbns' => ['required', 'string', 'max:5000']]);

        $seen = [];
        $rows = [];
        $skipped = 0;
        foreach (preg_split('/[\s,;]+/', $data['isbns'], -1, PREG_SPLIT_NO_EMPTY) as $raw) {
            $clean = Isbn::clean($raw);
            $key = $clean && Isbn::isValid($clean) ? Isbn::to13($clean) : $raw;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            if (count($rows) >= self::MAX_PER_BATCH) {
                $skipped++;

                continue;
            }
            if (! $clean || ! Isbn::isValid($clean)) {
                $rows[] = ['isbn' => $raw, 'status' => 'invalid'];

                continue;
            }
            $dup = $library->editions()->with('work')->where('isbn', $key)->first();
            if ($dup) {
                $rows[] = ['isbn' => $key, 'status' => 'duplicate', 'title' => $dup->work->title, 'work_id' => $dup->work_id];

                continue;
            }
            $cands = $lookup->findAll($key);
            if ($cands) {
                $merged = IsbnLookup::merge($cands);
                $rows[] = array_merge(['isbn' => $key, 'status' => 'found', 'source' => implode(' + ', array_column($cands, 'source')), 'notes_src' => $lookup->notes],
                    $merged, self::flatten($merged), ['candidates' => array_map(fn ($c) => array_merge($c, self::flatten($c)), $cands),
                        'covers' => array_values(array_unique(collect($cands)->pluck('covers')->flatten()->filter()->all()))]);
            } else {
                $rows[] = ['isbn' => $key, 'status' => 'notfound', 'notes' => $lookup->notes];
            }
        }

        return view('catalog.import-preview', [
            'library' => $library, 'rows' => $rows, 'skipped' => $skipped,
            'locations' => Location::paths($library->id),
        ]);
    }

    /** Campos de lista a texto editable en la vista previa. */
    private static function flatten(array $r): array
    {
        return [
            'authors' => implode(', ', $r['authors'] ?? []),
            'subjects' => implode('; ', $r['subjects'] ?? []),
            'language' => Languages::normalize($r['language'] ?? null),
            'author_sort_first' => $r['author_sort'][0] ?? '',
            'signature' => Signature::build($r['udc'] ?? ($r['dewey'] ?? null), $r['author_sort'][0] ?? $r['authors'][0] ?? null, $r['title'] ?? null),
        ];
    }

    /** Importa registros MARCXML (exportados de este programa, de Koha, de la BNE…) pasando por la misma vista previa. */
    public function previewMarc(Request $request, Library $library)
    {
        $this->canEdit($library);
        $request->validate(['marc' => ['required', 'file', 'max:5120', 'mimes:xml,txt']]);
        $records = BneSru::parse((string) file_get_contents($request->file('marc')->getRealPath()), 'MARCXML');
        if (! $records) {
            return back()->withErrors(['marc' => __('catalog.marc_import_empty')]);
        }

        $rows = [];
        $skipped = max(0, count($records) - self::MAX_MARC_RECORDS);
        foreach (array_slice($records, 0, self::MAX_MARC_RECORDS) as $r) {
            $isbn = ! empty($r['isbn']) && Isbn::isValid($r['isbn']) ? Isbn::to13($r['isbn']) : null;
            $dup = $isbn ? $library->editions()->with('work')->where('isbn', $isbn)->first() : null;
            if ($dup) {
                $rows[] = ['isbn' => $isbn, 'status' => 'duplicate', 'title' => $dup->work->title, 'work_id' => $dup->work_id];

                continue;
            }
            $rows[] = array_merge(['status' => 'found'], $r, ['isbn' => $isbn ?? ''], self::flatten($r));
        }

        return view('catalog.import-preview', ['library' => $library, 'rows' => $rows, 'skipped' => $skipped, 'locations' => Location::paths($library->id)]);
    }

    public function store(Request $request, Library $library)
    {
        $this->canEdit($library);
        $request->validate([
            'rows' => ['required', 'array', 'max:'.self::MAX_MARC_RECORDS],
            'location_id' => ['nullable', Rule::exists('locations', 'id')->where('library_id', $library->id)],
        ]);

        $created = 0;
        $skipped = 0;
        foreach ($request->input('rows') as $row) {
            if (empty($row['include'])) {
                continue;
            }
            $clean = Isbn::clean($row['isbn'] ?? null);
            // Los registros MARC pueden no traer ISBN; el resto de altas lo exige.
            $noIsbnOk = ($row['status'] ?? '') === 'found' && ($row['source'] ?? '') === 'MARCXML' && blank($row['isbn'] ?? null) && filled($row['title'] ?? null);
            if (! $noIsbnOk && (! $clean || ! Isbn::isValid($clean))) {
                $skipped++;

                continue;
            }
            $isbn = $noIsbnOk ? null : Isbn::to13($clean);
            if ($isbn && $library->editions()->where('isbn', $isbn)->exists()) {
                $skipped++;

                continue;
            }
            $found = ($row['status'] ?? '') === 'found' && filled($row['title'] ?? null);

            DB::transaction(function () use ($library, $request, $row, $isbn, $found) {
                $work = new Work([
                    'title' => $found ? Str::limit(trim($row['title']), 255, '') : 'ISBN '.$isbn,
                    'series' => $found ? Str::limit($row['series'] ?? '', 255, '') ?: null : null,
                    'genre' => $found ? Str::limit($row['genre'] ?? '', 100, '') ?: null : null,
                    'dewey' => $found ? Str::limit($row['dewey'] ?? '', 40, '') ?: null : null,
                    'udc' => $found ? Str::limit($row['udc'] ?? '', 60, '') ?: null : null,
                    'subtitle' => $found ? Str::limit($row['subtitle'] ?? '', 255, '') ?: null : null,
                    'original_title' => $found ? Str::limit($row['original_title'] ?? '', 255, '') ?: null : null,
                    'contents' => $found ? Str::limit($row['contents'] ?? '', 10000, '') ?: null : null,
                    'summary' => $found ? Str::limit($row['summary'] ?? '', 10000, '') ?: null : null,
                    'language' => $found ? Str::limit($row['language'] ?? '', 10, '') ?: null : null,
                    'pending' => ! $found,
                ]);
                $work->library_id = $library->id;
                $work->created_by = $request->user()->id;
                $work->save();

                if ($found) {
                    $subjects = collect(explode(';', (string) ($row['subjects'] ?? '')))->map(fn ($t) => Str::limit(trim($t), 200, ''))->filter()->unique(fn ($t) => mb_strtolower($t))->take(30)->all();
                    if ($subjects) {
                        $scheme = str_starts_with((string) ($row['source'] ?? ''), 'BNE') ? 'bne' : (($row['source'] ?? '') === 'MARCXML' ? 'other' : 'own');
                        Subject::syncNames($library, $work, $subjects, $scheme);
                    }
                    foreach (array_slice(array_filter(array_map('trim', explode(',', (string) ($row['authors'] ?? '')))), 0, 10) as $i => $name) {
                        $person = $library->people()->firstOrCreate(['name' => Str::limit($name, 255, '')]);
                        $work->contributions()->create(['person_id' => $person->id, 'role' => 'author', 'position' => $i]);
                    }
                }

                $edition = new Edition([
                    'isbn' => $isbn,
                    'publisher' => $found ? Str::limit($row['publisher'] ?? '', 255, '') ?: null : null,
                    'published' => $found ? Str::limit($row['published'] ?? '', 20, '') ?: null : null,
                    'place' => $found ? Str::limit($row['place'] ?? '', 255, '') ?: null : null,
                    'edition_number' => $found ? Str::limit($row['edition_number'] ?? '', 50, '') ?: null : null,
                    'illustrations' => $found ? Str::limit($row['illustrations'] ?? '', 100, '') ?: null : null,
                    'dimensions' => $found ? Str::limit($row['dimensions'] ?? '', 50, '') ?: null : null,
                    'binding' => $found ? Str::limit($row['binding'] ?? '', 50, '') ?: null : null,
                    'oclc' => $found ? Str::limit(preg_replace('/\D+/', '', (string) ($row['oclc'] ?? '')), 30, '') ?: null : null,
                    'lccn' => $found ? Str::limit($row['lccn'] ?? '', 30, '') ?: null : null,
                    'legal_deposit' => $found ? Str::limit($row['legal_deposit'] ?? '', 40, '') ?: null : null,
                    'weight_g' => $found && ctype_digit((string) ($row['weight_g'] ?? '')) ? min((int) $row['weight_g'], 100000) ?: null : null,
                    'url' => $found && preg_match('#^https?://#i', (string) ($row['url'] ?? '')) ? Str::limit($row['url'], 500, '') : null,
                    'notes' => $found ? Str::limit($row['notes'] ?? '', 5000, '') ?: null : null,
                    'pages' => $found && ctype_digit((string) ($row['pages'] ?? '')) ? min((int) $row['pages'], 100000) ?: null : null,
                ]);
                $edition->library_id = $library->id;
                $edition->work_id = $work->id;
                $edition->save();

                if ($found && filled($row['cover_url'] ?? null) && ($img = IsbnLookup::downloadCover($row['cover_url']))) {
                    $path = 'covers/'.$library->id.'/'.Str::random(40).'.'.$img[1];
                    Storage::disk('local')->put($path, $img[0]);
                    $edition->forceFill(['cover_path' => $path, 'cover_url' => Str::limit($row['cover_url'], 500, '')])->save();
                }

                // Ficha pendiente → sin ejemplar. Encontrada → ejemplar en la ubicación elegida.
                if ($found) {
                    $copy = $library->copies()->make(['location_id' => $request->input('location_id') ?: null, 'condition' => 'good']);
                    $copy->signature = Str::limit(trim((string) ($row['signature'] ?? '')), 60, '') ?: Signature::forWork($work) ?: null;
                    $copy->edition_id = $edition->id;
                    $copy->save();
                }
                Audit::log('work.imported', $work, ['isbn' => $isbn], $library->id);
            });
            $created++;
        }

        return redirect()->route('works.index', $library)->with('status', __('catalog.import_done', ['n' => $created, 's' => $skipped]));
    }
}
