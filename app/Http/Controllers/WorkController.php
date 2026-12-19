<?php

namespace App\Http\Controllers;


use App\Enums\ContributorRole;
use App\Models\Copy;
use App\Models\Edition;
use App\Models\Library;
use App\Models\Location;
use App\Models\Reading;
use App\Models\Subject;
use App\Models\Work;
use App\Support\Audit;
use App\Support\CatalogColumns;
use App\Support\Signature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WorkController extends CatalogController
{
    public function index(Request $request, Library $library)
    {
        $this->canView($library);

        $q = trim((string) $request->query('q'));
        $works = $library->works()->with(['contributions.person', 'editions' => fn ($e) => $e->withCount('copies')])->withCount('editions');

        if ($q !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
            $works->where(function ($w) use ($like) {
                $w->where('title', 'like', $like)->orWhere('original_title', 'like', $like)
                    ->orWhere('subtitle', 'like', $like)->orWhere('series', 'like', $like)
                    ->orWhere('genre', 'like', $like)->orWhere('dewey', 'like', $like)->orWhere('udc', 'like', $like)
                    ->orWhereHas('subjects', fn ($s) => $s->where('name', 'like', $like))
                    ->orWhereHas('contributions.person', fn ($p) => $p->where('name', 'like', $like))
                    ->orWhereHas('editions', fn ($e) => $e->where('isbn', 'like', $like)->orWhere('publisher', 'like', $like));
            });
        }
        if ($id = (int) $request->query('category')) {
            $works->whereHas('categories', fn ($c) => $c->where('categories.id', $id));
        }
        if ($id = (int) $request->query('tag')) {
            $works->whereHas('tags', fn ($c) => $c->where('tags.id', $id));
        }
        if ($id = (int) $request->query('subject')) {
            $subject = $library->subjects()->find($id);
            if ($subject) {
                $works->whereHas('subjects', fn ($c) => $c->whereIn('subjects.id', $subject->descendantIds()));
            }
        }
        if ($id = (int) $request->query('location')) {
            $loc = $library->locations()->find($id);
            if ($loc) {
                $works->whereHas('editions.copies', fn ($c) => $c->whereIn('location_id', $loc->descendantIds()));
            }
        }
        $kind = in_array($request->query('tipo'), Work::KINDS, true) ? $request->query('tipo') : null;
        if ($kind) {
            $works->where('kind', $kind);
        }
        if ($request->query('pending')) {
            $works->where('pending', true);
        }
        if ($request->query('person')) {
            $pid = (int) $request->query('person');
            $works->whereHas('contributions', fn ($c) => $c->where('person_id', $pid));
        }

        // Preferencias de vista: la URL manda y se recuerdan en una cookie para la próxima vez.
        $saved = json_decode((string) $request->cookie('cat_prefs'), true);
        $saved = is_array($saved) ? $saved : [];
        $view = $request->query('vista', $saved['vista'] ?? 'portadas');
        $view = in_array($view, CatalogColumns::VIEWS, true) ? $view : 'portadas';
        $sort = $request->query('orden', $saved['orden'] ?? 'titulo');
        $sort = in_array($sort, CatalogColumns::SORTS, true) ? $sort : 'titulo';
        $perPage = (int) $request->query('por_pagina', $saved['por_pagina'] ?? 24);
        $perPage = in_array($perPage, [24, 48, 100], true) ? $perPage : 24;
        $cols = $request->has('cols') ? (array) $request->query('cols') : ($saved['cols'] ?? CatalogColumns::DEFAULT);
        $cols = array_values(array_intersect(array_keys(CatalogColumns::ALL), array_map('strval', $cols)));
        if ($request->hasAny(['vista', 'orden', 'por_pagina', 'cols']) || $request->has('guardar_vista')) {
            Cookie::queue('cat_prefs', json_encode(['vista' => $view, 'orden' => $sort, 'por_pagina' => $perPage, 'cols' => $cols]), 60 * 24 * 365);
        }

        match ($sort) {
            'recientes' => $works->orderByDesc('works.id'),
            'autor' => $works->orderByRaw('(select min(p.name) from contributions c join people p on p.id = c.person_id where c.work_id = works.id) is null')
                ->orderByRaw('(select min(p.name) from contributions c join people p on p.id = c.person_id where c.work_id = works.id)')->orderBy('title'),
            'anio' => $works->orderByRaw('(select min(e.published) from editions e where e.work_id = works.id and e.deleted_at is null) is null')
                ->orderByRaw('(select min(e.published) from editions e where e.work_id = works.id and e.deleted_at is null)')->orderBy('title'),
            default => $works->orderBy('title'),
        };

        if ($view === 'tabla') {
            $works->with(['categories', 'subjects', 'tags', 'editions.copies.location']);
        }

        return view('catalog.index', [
            'library' => $library,
            'view' => $view, 'sort' => $sort, 'perPage' => $perPage, 'cols' => $cols,
            'works' => $works->paginate($perPage)->withQueryString(),
            'q' => $q,
            'kind' => $kind,
            'categories' => $library->categories()->orderBy('name')->get(),
            'tags' => $library->tags()->orderBy('name')->get(),
            'subjects' => $library->subjects()->orderBy('name')->get(['id', 'name']),
            'locations' => Location::paths($library->id),
            'canEdit' => $request->user()->can('edit-catalog', $library),
            'total' => $library->works()->count(),
        ]);
    }

    public function create(Request $request, Library $library)
    {
        $this->canEdit($library);

        $work = new Work;
        $work->kind = in_array($request->query('tipo'), Work::KINDS, true) ? $request->query('tipo') : 'book';

        $data = $this->formData($library, $work, withEdition: true);
        if ($request->boolean('prefill')) {
            $q = fn (string $k, int $max) => mb_substr(trim((string) $request->query($k)), 0, $max) ?: null;
            $work->fill(['title' => $q('title', 255), 'subtitle' => $q('subtitle', 255), 'language' => $q('language', 10), 'summary' => $q('summary', 10000)]);
            $names = array_slice(array_filter(array_map('trim', explode('|', (string) $request->query('authors')))), 0, 10);
            $data['rows'] = old('contributors', array_map(fn ($n) => ['name' => mb_substr($n, 0, 255), 'role' => 'author'], $names) ?: $data['rows']);
            $data['edition'] = new Edition(array_filter([
                'isbn' => $q('isbn', 30), 'publisher' => $q('publisher', 255), 'published' => $q('published', 20),
                'pages' => ctype_digit((string) $request->query('pages')) ? (int) $request->query('pages') : null,
            ]));
        }

        return view('catalog.work-form', $data);
    }

    public function store(Request $request, Library $library)
    {
        $this->canEdit($library);
        $data = $this->validated($request, $library, null);
        $work = DB::transaction(function () use ($data, $library, $request) {
            $work = new Work($data['work']);
            $work->kind = $data['kind'];
            $work->library_id = $library->id;
            $work->created_by = $request->user()->id;
            $work->save();
            $this->syncRelations($work, $library, $data);

            if ($data['edition']) {
                $edition = new Edition($data['edition']);
                $edition->library_id = $library->id;
                $edition->work_id = $work->id;
                $edition->save();
                EditionController::storeCover($request, $library, $edition);
                if ($request->boolean('add_copy')) {
                    $copy = new Copy($data['copy']);
                    $copy->signature ??= Signature::forWork($work) ?: null;
                    $copy->library_id = $library->id;
                    $copy->edition_id = $edition->id;
                    $copy->save();
                }
            } else {
                $work->forceFill(['pending' => true])->save();
            }

            return $work;
        });
        Audit::log('work.created', $work, ['title' => $work->title], $library->id);

        return redirect()->route('works.show', [$library, $work])->with('status', __('catalog.saved_work'));
    }

    public function show(Request $request, Library $library, Work $work)
    {
        $this->canView($library);
        $work->load(['contributions.person', 'categories', 'tags', 'subjects.parent', 'editions.copies.location', 'editions.copies.openLoan.borrower']);

        return view('catalog.show', [
            'library' => $library,
            'work' => $work,
            'canEdit' => $request->user()->can('edit-catalog', $library),
            'locations' => Location::paths($library->id),
            'reading' => Reading::where('user_id', $request->user()->id)->where('work_id', $work->id)->first(),
            'members' => $library->members()->orderBy('name')->get(['users.id', 'users.name']),
        ]);
    }

    public function edit(Library $library, Work $work)
    {
        $this->canEdit($library);
        $data = $this->formData($library, $work, withEdition: false);
        // Un solo formulario para la obra y su edición principal; las demás ediciones se editan desde su tarjeta.
        $data['edition'] = $work->editions()->orderBy('id')->first() ?? new Edition;
        $data['editEdition'] = true;
        $data['editionCount'] = $work->editions()->count();

        return view('catalog.work-form', $data);
    }

    public function update(Request $request, Library $library, Work $work)
    {
        $this->canEdit($library);
        $data = $this->validated($request, $library, $work);
        DB::transaction(function () use ($work, $data, $library, $request) {
            $work->fill($data['work'])->save();
            $this->syncRelations($work, $library, $data);

            $edition = $work->editions()->orderBy('id')->first();
            if ($edition) {
                $edition->fill($data['edition'] ?? [])->save();
                if ($request->boolean('remove_cover') && $edition->cover_path) {
                    \Illuminate\Support\Facades\Storage::disk('local')->delete($edition->cover_path);
                    $edition->forceFill(['cover_path' => null, 'cover_url' => null])->save();
                }
            } elseif ($data['edition']) {
                $edition = new Edition($data['edition']);
                $edition->library_id = $library->id;
                $edition->work_id = $work->id;
                $edition->save();
                $work->forceFill(['pending' => false])->save();
            }
            if ($edition) {
                EditionController::storeCover($request, $library, $edition);
            }
        });
        Audit::log('work.updated', $work, ['title' => $work->title], $library->id);

        return redirect()->route('works.show', [$library, $work])->with('status', __('app.saved'));
    }

    public function destroy(Library $library, Work $work)
    {
        $this->canEdit($library);
        DB::transaction(function () use ($work) {
            Copy::whereIn('edition_id', $work->editions()->pluck('id'))->delete();
            $work->editions()->delete();
            $work->delete();
        });
        Audit::log('work.deleted', $work, ['title' => $work->title], $library->id);

        return redirect()->route('works.index', $library)->with('status', __('catalog.trashed_work'));
    }

    private function formData(Library $library, Work $work, bool $withEdition): array
    {
        $work->loadMissing(['contributions.person', 'categories', 'tags', 'subjects']);
        $rows = $work->exists
            ? $work->contributions->map(fn ($c) => ['name' => $c->person->name, 'role' => $c->role])->all()
            : [['name' => '', 'role' => 'author']];

        return [
            'library' => $library,
            'work' => $work,
            'withEdition' => $withEdition,
            'rows' => old('contributors', $rows),
            'categories' => $library->categories()->orderBy('name')->get(),
            'selectedCategories' => old('categories', $work->categories->pluck('id')->all()),
            'subjectsText' => old('subjects', $work->subjects->pluck('name')->implode('; ')),
            'subjectNames' => $library->subjects()->orderBy('name')->pluck('name'),
            'tagsText' => old('tags', $work->tags->pluck('name')->implode(', ')),
            'locations' => Location::paths($library->id),
            'people' => $library->people()->orderBy('name')->pluck('name'),
        ];
    }

    private function validated(Request $request, Library $library, ?Work $work): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'original_title' => ['nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:10000'],
            'series' => ['nullable', 'string', 'max:255'],
            'series_volume' => ['nullable', 'string', 'max:30'],
            'language' => ['nullable', 'string', 'max:10'],
            'genre' => ['nullable', 'string', 'max:100'],
            'original_language' => ['nullable', 'string', 'max:10'],
            'first_published' => ['nullable', 'string', 'max:20'],
            'dewey' => ['nullable', 'string', 'max:40'],
            'udc' => ['nullable', 'string', 'max:60'],
            'country' => ['nullable', 'string', 'max:60'],
            'audience' => ['nullable', 'string', 'max:60'],
            'awards' => ['nullable', 'string', 'max:5000'],
            'contents' => ['nullable', 'string', 'max:10000'],
            'subjects' => ['nullable', 'string', 'max:2000'],
            'contributors' => ['nullable', 'array', 'max:30'],
            'contributors.*.name' => ['nullable', 'string', 'max:255'],
            'contributors.*.role' => ['nullable', Rule::enum(ContributorRole::class)],
            'categories' => ['nullable', 'array'],
            'categories.*' => [Rule::exists('categories', 'id')->where('library_id', $library->id)],
            'tags' => ['nullable', 'string', 'max:1000'],
            'kind' => ['nullable', Rule::in(Work::KINDS)],
            'issn' => ['nullable', 'string', 'regex:/^\d{4}-?\d{3}[\dXx]$/'],
        ];
        CopyController::commaPrice($request);
        $primary = $work?->editions()->orderBy('id')->first();
        $hasEdition = $primary !== null || (collect(EditionController::FIELDS)->contains(fn ($f) => filled($request->input($f))) || $request->hasFile('cover'));
        $rules += EditionController::rules($library, $primary);
        $rules += ['remove_cover' => ['nullable', 'boolean']];
        if (! $work) {
            $rules += [
                'add_copy' => ['nullable', 'boolean'],
                'location_id' => ['nullable', Rule::exists('locations', 'id')->where('library_id', $library->id)],
                'condition' => ['nullable', Rule::in(Copy::CONDITIONS)],
                'acquired_on' => ['nullable', 'date'],
                'acquired_from' => ['nullable', 'string', 'max:255'],
                'price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
                'currency' => ['nullable', 'string', 'size:3', 'alpha'],
                'acquisition_method' => ['nullable', Rule::in(Copy::METHODS)],
                'current_value' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
                'signature' => ['nullable', 'string', 'max:60'],
                'inventory_number' => ['nullable', 'string', 'max:40'],
            ];
        }
        $v = $request->validate($rules);
        $v = EditionController::normalize($v);

        if (filled($v['issn'] ?? null)) {
            $i = strtoupper(str_replace('-', '', $v['issn']));
            $v['issn'] = substr($i, 0, 4).'-'.substr($i, 4);
        }

        return [
            'kind' => $work?->kind ?? ($v['kind'] ?? 'book'),
            'work' => collect($v)->only(['title', 'issn', 'original_title', 'subtitle', 'summary', 'series', 'series_volume', 'language', 'genre', 'original_language', 'first_published', 'dewey', 'udc', 'country', 'audience', 'awards', 'contents'])->map(fn ($x) => $x === '' ? null : $x)->all(),
            'contributors' => collect($v['contributors'] ?? [])->filter(fn ($c) => filled($c['name'] ?? null))->values()->all(),
            'categories' => $v['categories'] ?? [],
            'subjects' => collect(explode(';', (string) ($v['subjects'] ?? '')))->map(fn ($t) => trim($t))->filter()->unique(fn ($t) => mb_strtolower($t))->take(30)->all(),
            'tags' => collect(explode(',', (string) ($v['tags'] ?? '')))->map(fn ($t) => trim($t))->filter()->unique(fn ($t) => mb_strtolower($t))->take(30)->all(),
            'edition' => $hasEdition ? collect($v)->only(EditionController::FIELDS)->map(fn ($x) => $x === '' ? null : $x)->all() : null,
            'copy' => CopyController::clean(['location_id' => $v['location_id'] ?? null, 'condition' => $v['condition'] ?? 'good', 'acquired_on' => $v['acquired_on'] ?? null, 'acquired_from' => $v['acquired_from'] ?? null, 'price' => $v['price'] ?? null, 'currency' => $v['currency'] ?? null, 'acquisition_method' => $v['acquisition_method'] ?? null, 'current_value' => $v['current_value'] ?? null, 'signature' => $v['signature'] ?? null, 'inventory_number' => $v['inventory_number'] ?? null]),
        ];
    }

    private function syncRelations(Work $work, Library $library, array $data): void
    {
        $work->contributions()->delete();
        foreach ($data['contributors'] as $i => $c) {
            $person = $library->people()->firstOrCreate(['name' => trim($c['name'])]);
            $work->contributions()->create(['person_id' => $person->id, 'role' => $c['role'] ?: 'author', 'position' => $i]);
        }
        $work->categories()->sync($data['categories']);
        $tagIds = collect($data['tags'])->map(fn ($name) => $library->tags()->firstOrCreate(['name' => $name])->id);
        $work->tags()->sync($tagIds->all());
        Subject::syncNames($library, $work, $data['subjects']);
    }
}
