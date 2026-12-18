<?php

namespace App\Http\Controllers;

use App\Models\Edition;
use App\Models\Library;
use App\Models\Work;
use App\Support\Audit;
use App\Support\Isbn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EditionController extends CatalogController
{
    public const FIELDS = ['isbn', 'publisher', 'place', 'published', 'edition_number', 'volume', 'issue_number', 'scale', 'area', 'sheet_number', 'format', 'pages', 'dimensions', 'illustrations', 'weight_g', 'printing', 'legal_deposit', 'binding', 'oclc', 'lccn', 'url', 'notes'];

    public static function rules(Library $library, ?Edition $edition): array
    {
        return [
            'isbn' => ['nullable', 'string', 'max:30', function ($attr, $value, $fail) use ($library, $edition) {
                $isbn = Isbn::clean($value);
                if ($isbn === null) {
                    return;
                }
                if (! Isbn::isValid($isbn)) {
                    return $fail(__('catalog.isbn_invalid'));
                }
                $dup = $library->editions()->where('isbn', Isbn::to13($isbn))->when($edition, fn ($q) => $q->where('id', '!=', $edition->id))->exists();
                if ($dup) {
                    $fail(__('catalog.isbn_duplicate'));
                }
            }],
            'publisher' => ['nullable', 'string', 'max:255'],
            'place' => ['nullable', 'string', 'max:255'],
            'published' => ['nullable', 'string', 'max:20'],
            'edition_number' => ['nullable', 'string', 'max:50'],
            'volume' => ['nullable', 'string', 'max:30'],
            'issue_number' => ['nullable', 'string', 'max:30'],
            'scale' => ['nullable', 'string', 'max:30', 'regex:/^\s*(1\s*:\s*)?[\d.,\s]+$/'],
            'area' => ['nullable', 'string', 'max:255'],
            'sheet_number' => ['nullable', 'string', 'max:30'],
            'format' => ['nullable', 'string', 'max:50'],
            'pages' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'dimensions' => ['nullable', 'string', 'max:50'],
            'illustrations' => ['nullable', 'string', 'max:100'],
            'weight_g' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'printing' => ['nullable', 'string', 'max:50'],
            'legal_deposit' => ['nullable', 'string', 'max:40'],
            'binding' => ['nullable', 'string', 'max:50'],
            'oclc' => ['nullable', 'string', 'max:30'],
            'lccn' => ['nullable', 'string', 'max:30'],
            'url' => ['nullable', 'url:http,https', 'max:500'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'cover' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ];
    }

    /** ISBN siempre guardado como ISBN-13 sin guiones. */
    public static function normalize(array $v): array
    {
        if (array_key_exists('isbn', $v)) {
            $i = Isbn::clean($v['isbn']);
            $v['isbn'] = $i ? Isbn::to13($i) : null;
        }

        if (filled($v['scale'] ?? null)) {
            // Solo el divisor: «1:25.000» y «25 000» se guardan como 25000.
            $v['scale'] = preg_replace('/\D+/', '', preg_replace('/^\s*1\s*:/', '', $v['scale']));
        }

        return $v;
    }

    public static function storeCover(Request $request, Library $library, Edition $edition): void
    {
        $file = $request->file('cover');
        if (! $file) {
            return;
        }
        $path = $file->storeAs('covers/'.$library->id, Str::random(40).'.'.($file->guessExtension() ?: 'jpg'), 'local');
        if ($edition->cover_path) {
            Storage::disk('local')->delete($edition->cover_path);
        }
        $edition->forceFill(['cover_path' => $path])->save();
    }

    public function create(Library $library, Work $work)
    {
        $this->canEdit($library);

        return view('catalog.edition-form', ['library' => $library, 'work' => $work, 'edition' => new Edition]);
    }

    public function store(Request $request, Library $library, Work $work)
    {
        $this->canEdit($library);
        $data = self::normalize($request->validate(self::rules($library, null)));
        $edition = new Edition(collect($data)->only(self::FIELDS)->map(fn ($x) => $x === '' ? null : $x)->all());
        $edition->library_id = $library->id;
        $edition->work_id = $work->id;
        $edition->save();
        self::storeCover($request, $library, $edition);
        if ($work->pending) {
            $work->forceFill(['pending' => false])->save();
        }
        Audit::log('edition.created', $edition, ['work' => $work->title], $library->id);

        return redirect()->route('works.show', [$library, $work])->with('status', __('app.saved'));
    }

    public function edit(Library $library, Work $work, Edition $edition)
    {
        $this->canEdit($library);

        return view('catalog.edition-form', compact('library', 'work', 'edition'));
    }

    public function update(Request $request, Library $library, Work $work, Edition $edition)
    {
        $this->canEdit($library);
        $data = self::normalize($request->validate(self::rules($library, $edition)));
        $edition->fill(collect($data)->only(self::FIELDS)->map(fn ($x) => $x === '' ? null : $x)->all())->save();
        if ($request->boolean('remove_cover') && $edition->cover_path) {
            Storage::disk('local')->delete($edition->cover_path);
            $edition->forceFill(['cover_path' => null, 'cover_url' => null])->save();
        }
        self::storeCover($request, $library, $edition);
        Audit::log('edition.updated', $edition, ['work' => $work->title], $library->id);

        return redirect()->route('works.show', [$library, $work])->with('status', __('app.saved'));
    }

    public function destroy(Library $library, Work $work, Edition $edition)
    {
        $this->canEdit($library);
        $edition->copies()->delete();
        $edition->delete();
        Audit::log('edition.deleted', $edition, ['work' => $work->title], $library->id);

        return redirect()->route('works.show', [$library, $work])->with('status', __('catalog.trashed_edition'));
    }

    /** Sirve la portada desde el almacenamiento privado, solo a miembros de la biblioteca. */
    public function cover(Library $library, Edition $edition)
    {
        $this->canView($library);
        abort_unless($edition->cover_path && Storage::disk('local')->exists($edition->cover_path), 404);

        return Storage::disk('local')->response($edition->cover_path, null, ['Cache-Control' => 'private, max-age=86400']);
    }
}
