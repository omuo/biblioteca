<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Library;
use App\Support\Audit;
use Illuminate\Http\Request;

class LibraryController extends Controller
{
    public function index()
    {
        return view('admin.libraries.index', ['libraries' => Library::withCount('members')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.libraries.form', ['library' => new Library]);
    }

    public function store(Request $request)
    {
        $library = Library::create($this->data($request));
        Audit::log('library.created', $library, [], $library->id);

        return redirect()->route('libraries.show', $library)->with('status', __('app.saved'));
    }

    public function edit(Library $library)
    {
        return view('admin.libraries.form', compact('library'));
    }

    public function update(Request $request, Library $library)
    {
        $library->update($this->data($request));
        Audit::log('library.updated', $library, [], $library->id);

        return redirect()->route('admin.libraries.index')->with('status', __('app.saved'));
    }

    public function destroy(Library $library)
    {
        $library->delete();
        Audit::log('library.deleted', $library, [], $library->id);

        return redirect()->route('admin.libraries.index')->with('status', __('app.trash.moved'));
    }

    private function data(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
