<?php

namespace App\Http\Controllers;

use App\Models\Copy;
use App\Models\Edition;
use App\Models\Library;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CopyController extends CatalogController
{
    private function rules(Library $library): array
    {
        return [
            'location_id' => ['nullable', Rule::exists('locations', 'id')->where('library_id', $library->id)],
            'condition' => ['required', Rule::in(Copy::CONDITIONS)],
            'acquired_on' => ['nullable', 'date'],
            'acquired_from' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function store(Request $request, Library $library, Edition $edition)
    {
        $this->canEdit($library);
        $copy = new Copy($request->validate($this->rules($library)));
        $copy->library_id = $library->id;
        $copy->edition_id = $edition->id;
        $copy->save();
        Audit::log('copy.created', $copy, ['edition' => $edition->id], $library->id);

        return redirect()->route('works.show', [$library, $edition->work_id])->with('status', __('app.saved'));
    }

    public function update(Request $request, Library $library, Copy $copy)
    {
        $this->canEdit($library);
        $copy->fill($request->validate($this->rules($library)))->save();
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
