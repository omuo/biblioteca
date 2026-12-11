<?php

namespace App\Http\Controllers;

use App\Models\Library;
use App\Models\Location;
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
}
