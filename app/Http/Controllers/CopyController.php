<?php

namespace App\Http\Controllers;

use App\Models\Copy;
use App\Models\Edition;
use App\Models\Library;
use App\Support\Audit;
use App\Support\Signature;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CopyController extends CatalogController
{
    public static function copyRules(Library $library): array
    {
        return [
            'location_id' => ['nullable', Rule::exists('locations', 'id')->where('library_id', $library->id)],
            'condition' => ['required', Rule::in(Copy::CONDITIONS)],
            'acquired_on' => ['nullable', 'date'],
            'acquired_from' => ['nullable', 'string', 'max:255'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'currency' => ['nullable', 'string', 'size:3', 'alpha'],
            'acquisition_method' => ['nullable', Rule::in(Copy::METHODS)],
            'current_value' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'signature' => ['nullable', 'string', 'max:60'],
            'inventory_number' => ['nullable', 'string', 'max:40'],
            'barcode' => ['nullable', 'string', 'max:40'],
            'inscription' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** Acepta «19,95» además de «19.95». */
    public static function commaPrice(Request $request): void
    {
        foreach (['price', 'current_value'] as $k) {
            if (is_string($request->input($k))) {
                $request->merge([$k => str_replace(',', '.', trim($request->input($k)))]);
            }
        }
    }

    /** Cadenas vacías a null y moneda en mayúsculas (si hay precio y no moneda, euros). */
    public static function clean(array $v): array
    {
        $v = array_map(fn ($x) => $x === '' ? null : $x, $v);
        if (isset($v['currency'])) {
            $v['currency'] = strtoupper($v['currency']);
        } elseif (isset($v['price']) || isset($v['current_value'])) {
            $v['currency'] = 'EUR';
        }

        return $v;
    }

    public function store(Request $request, Library $library, Edition $edition)
    {
        $this->canEdit($library);
        self::commaPrice($request);
        $copy = new Copy(self::clean($request->validate(self::copyRules($library))));
        $copy->library_id = $library->id;
        $copy->edition_id = $edition->id;
        $copy->signature ??= Signature::forWork($edition->work) ?: null;
        $copy->save();
        Audit::log('copy.created', $copy, ['edition' => $edition->id], $library->id);

        return redirect()->route('works.show', [$library, $edition->work_id])->with('status', __('app.saved'));
    }

    public function update(Request $request, Library $library, Copy $copy)
    {
        $this->canEdit($library);
        self::commaPrice($request);
        $copy->fill(self::clean($request->validate(self::copyRules($library))));
        $copy->signature ??= Signature::forWork($copy->edition->work) ?: null;
        $copy->save();
        Audit::log('copy.updated', $copy, [], $library->id);

        return redirect()->route('works.show', [$library, $copy->edition->work_id])->with('status', __('app.saved'));
    }

    public function destroy(Library $library, Copy $copy)
    {
        $this->canEdit($library);
        if ($copy->loans()->open()->exists()) {
            return back()->with('warning', __('loans.cannot_delete'));
        }
        $copy->delete();
        Audit::log('copy.deleted', $copy, [], $library->id);

        return redirect()->route('works.show', [$library, $copy->edition->work_id])->with('status', __('catalog.trashed_copy'));
    }
}
