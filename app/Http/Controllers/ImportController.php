<?php

namespace App\Http\Controllers;

use App\Models\Edition;
use App\Models\Library;
use App\Models\Location;
use App\Models\Work;
use App\Support\Audit;
use App\Support\Isbn;
use App\Support\IsbnLookup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Alta de libros por ISBN: escribir, escanear o pegar una lista → vista previa → confirmar. */
class ImportController extends CatalogController
{
    private const MAX_PER_BATCH = 25;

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
            $found = $lookup->find($key);
            $rows[] = $found
                ? array_merge(['isbn' => $key, 'status' => 'found'], $found, ['authors' => implode(', ', $found['authors'] ?? [])])
                : ['isbn' => $key, 'status' => 'notfound', 'notes' => $lookup->notes];
        }

        return view('catalog.import-preview', [
            'library' => $library, 'rows' => $rows, 'skipped' => $skipped,
            'locations' => Location::paths($library->id),
        ]);
    }

    public function store(Request $request, Library $library)
    {
        $this->canEdit($library);
        $request->validate([
            'rows' => ['required', 'array', 'max:'.self::MAX_PER_BATCH],
            'location_id' => ['nullable', Rule::exists('locations', 'id')->where('library_id', $library->id)],
        ]);

        $created = 0;
        $skipped = 0;
        foreach ($request->input('rows') as $row) {
            if (empty($row['include'])) {
                continue;
            }
            $clean = Isbn::clean($row['isbn'] ?? null);
            if (! $clean || ! Isbn::isValid($clean)) {
                $skipped++;

                continue;
            }
            $isbn = Isbn::to13($clean);
            if ($library->editions()->where('isbn', $isbn)->exists()) {
                $skipped++;

                continue;
            }
            $found = ($row['status'] ?? '') === 'found' && filled($row['title'] ?? null);

            DB::transaction(function () use ($library, $request, $row, $isbn, $found) {
                $work = new Work([
                    'title' => $found ? Str::limit(trim($row['title']), 255, '') : 'ISBN '.$isbn,
                    'subtitle' => $found ? Str::limit($row['subtitle'] ?? '', 255, '') ?: null : null,
                    'summary' => $found ? Str::limit($row['summary'] ?? '', 10000, '') ?: null : null,
                    'language' => $found ? Str::limit($row['language'] ?? '', 10, '') ?: null : null,
                    'pending' => ! $found,
                ]);
                $work->library_id = $library->id;
                $work->created_by = $request->user()->id;
                $work->save();

                if ($found) {
                    foreach (array_slice(array_filter(array_map('trim', explode(',', (string) ($row['authors'] ?? '')))), 0, 10) as $i => $name) {
                        $person = $library->people()->firstOrCreate(['name' => Str::limit($name, 255, '')]);
                        $work->contributions()->create(['person_id' => $person->id, 'role' => 'author', 'position' => $i]);
                    }
                }

                $edition = new Edition([
                    'isbn' => $isbn,
                    'publisher' => $found ? Str::limit($row['publisher'] ?? '', 255, '') ?: null : null,
                    'published' => $found ? Str::limit($row['published'] ?? '', 20, '') ?: null : null,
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
