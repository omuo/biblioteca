<?php

namespace App\Http\Controllers;

use App\Models\Library;
use App\Models\Location;
use App\Models\Subject;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Ubicaciones físicas (jerarquía) y categorías de la biblioteca. */
class OrganizeController extends CatalogController
{
    public function index(Request $request, Library $library)
    {
        $this->canView($library);
        $counts = $library->copies()->selectRaw('location_id, count(*) as n')->groupBy('location_id')->pluck('n', 'location_id');

        return view('catalog.organize', [
            'library' => $library,
            'locations' => Location::paths($library->id),
            'counts' => $counts,
            'parents' => $library->locations()->pluck('parent_id', 'id'),
            'categories' => $library->categories()->withCount('works as n')->orderBy('name')->get(),
            'subjects' => $library->subjects()->withCount('works as n')->orderBy('name')->get(),
            'canEdit' => $request->user()->can('edit-catalog', $library),
        ]);
    }

    public function storeLocation(Request $request, Library $library)
    {
        $this->canEdit($library);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', Rule::exists('locations', 'id')->where('library_id', $library->id)],
        ]);
        $loc = $library->locations()->create(['name' => trim($data['name']), 'parent_id' => $data['parent_id'] ?? null]);
        Audit::log('location.created', $loc, ['name' => $loc->name], $library->id);

        return back()->with('status', __('app.saved'));
    }

    public function updateLocation(Request $request, Library $library, Location $location)
    {
        $this->canEdit($library);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', Rule::exists('locations', 'id')->where('library_id', $library->id)],
        ]);
        $parent = $data['parent_id'] ?? null;
        if ($parent && in_array((int) $parent, $location->descendantIds(), true)) {
            throw ValidationException::withMessages(['parent_id' => __('catalog.location_cycle')]);
        }
        $location->update(['name' => trim($data['name']), 'parent_id' => $parent]);
        Audit::log('location.updated', $location, ['name' => $location->name], $library->id);

        return back()->with('status', __('app.saved'));
    }

    public function destroyLocation(Library $library, Location $location)
    {
        $this->canEdit($library);
        if ($location->children()->exists() || $location->copies()->exists()) {
            return back()->with('warning', __('catalog.location_in_use'));
        }
        $location->delete();
        Audit::log('location.deleted', $location, ['name' => $location->name], $library->id);

        return back()->with('status', __('app.saved'));
    }

    public function storeCategory(Request $request, Library $library)
    {
        $this->canEdit($library);
        $data = $request->validate(['name' => ['required', 'string', 'max:255', Rule::unique('categories', 'name')->where('library_id', $library->id)]]);
        $c = $library->categories()->create(['name' => trim($data['name'])]);
        Audit::log('category.created', $c, ['name' => $c->name], $library->id);

        return back()->with('status', __('app.saved'));
    }

    public function destroyCategory(Library $library, \App\Models\Category $category)
    {
        $this->canEdit($library);
        $category->delete();
        Audit::log('category.deleted', $category, ['name' => $category->name], $library->id);

        return back()->with('status', __('app.saved'));
    }

    private function subjectRules(Library $library): array
    {
        return [
            'name' => ['required', 'string', 'max:200'],
            'scheme' => ['required', Rule::in(Subject::SCHEMES)],
            'code' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:2000'],
            'parent_id' => ['nullable', Rule::exists('subjects', 'id')->where('library_id', $library->id)],
        ];
    }

    public function storeSubject(Request $request, Library $library)
    {
        $this->canEdit($library);
        $data = $request->validate($this->subjectRules($library));
        $name = trim($data['name']);
        if ($library->subjects()->where('scheme', $data['scheme'])->where('name', $name)->exists()) {
            throw ValidationException::withMessages(['name' => __('catalog.subject_duplicate')]);
        }
        $s = $library->subjects()->create(['name' => $name, 'scheme' => $data['scheme'], 'code' => $data['code'] ?? null, 'note' => $data['note'] ?? null, 'parent_id' => $data['parent_id'] ?? null]);
        Audit::log('subject.created', $s, ['name' => $s->name], $library->id);

        return back()->with('status', __('app.saved'));
    }

    public function updateSubject(Request $request, Library $library, Subject $subject)
    {
        $this->canEdit($library);
        $data = $request->validate($this->subjectRules($library));
        $parent = $data['parent_id'] ?? null;
        if ($parent && in_array((int) $parent, $subject->descendantIds(), true)) {
            throw ValidationException::withMessages(['parent_id' => __('catalog.subject_cycle')]);
        }
        $name = trim($data['name']);
        if ($library->subjects()->where('scheme', $data['scheme'])->where('name', $name)->where('id', '!=', $subject->id)->exists()) {
            throw ValidationException::withMessages(['name' => __('catalog.subject_duplicate')]);
        }
        $subject->update(['name' => $name, 'scheme' => $data['scheme'], 'code' => $data['code'] ?? null, 'note' => $data['note'] ?? null, 'parent_id' => $parent]);
        Audit::log('subject.updated', $subject, ['name' => $subject->name], $library->id);

        return back()->with('status', __('app.saved'));
    }

    public function destroySubject(Library $library, Subject $subject)
    {
        $this->canEdit($library);
        $subject->delete();
        Audit::log('subject.deleted', $subject, ['name' => $subject->name], $library->id);

        return back()->with('status', __('app.saved'));
    }

    /** Importa un tesauro desde CSV: término;genérico;vocabulario;código;nota (cabecera opcional, ; o , como separador). */
    public function importSubjects(Request $request, Library $library)
    {
        $this->canEdit($library);
        $request->validate(['file' => ['required', 'file', 'max:2048', 'mimes:csv,txt']]);
        $text = (string) file_get_contents($request->file('file')->getRealPath());
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1');
        }
        $lines = array_values(array_filter(preg_split('/\r\n|\r|\n/', $text), fn ($l) => trim($l) !== ''));
        if (count($lines) > 5000) {
            throw ValidationException::withMessages(['file' => __('catalog.subjects_import_too_big')]);
        }
        $sep = substr_count($lines[0] ?? '', ';') >= substr_count($lines[0] ?? '', ',') ? ';' : ',';
        $rows = array_map(fn ($l) => array_map('trim', str_getcsv($l, $sep, '"', '')), $lines);
        if ($rows && in_array(mb_strtolower($rows[0][0] ?? ''), ['termino', 'término', 'term', 'name', 'nombre'], true)) {
            array_shift($rows);
        }

        $made = 0;
        $find = function (string $name, string $scheme) use ($library, &$made) {
            $s = $library->subjects()->where('scheme', $scheme)->where('name', $name)->first();
            if (! $s) {
                $s = $library->subjects()->create(['name' => $name, 'scheme' => $scheme]);
                $made++;
            }

            return $s;
        };
        foreach ($rows as $r) {
            $name = mb_substr($r[0] ?? '', 0, 200);
            if ($name === '') {
                continue;
            }
            $scheme = in_array(strtolower($r[2] ?? ''), Subject::SCHEMES, true) ? strtolower($r[2]) : 'own';
            $s = $find($name, $scheme);
            $upd = array_filter(['code' => mb_substr($r[3] ?? '', 0, 60), 'note' => mb_substr($r[4] ?? '', 0, 2000)], fn ($x) => $x !== '');
            if (! empty($r[1]) && ($broader = mb_substr($r[1], 0, 200)) !== $name) {
                $parent = $find($broader, $scheme);
                if (! in_array($parent->id, $s->descendantIds(), true)) {
                    $upd['parent_id'] = $parent->id;
                }
            }
            if ($upd) {
                $s->update($upd);
            }
        }
        Audit::log('subject.imported', null, ['created' => $made], $library->id);

        return back()->with('status', __('catalog.subjects_imported', ['n' => $made]));
    }
}
