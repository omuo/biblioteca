<?php

namespace App\Http\Controllers;

use App\Models\Library;
use App\Models\Subject;
use App\Support\Audit;
use App\Support\UnescoThesaurus;
use Illuminate\Http\Request;

/** Búsqueda en el Tesauro de la UNESCO (español) e incorporación de términos con su jerarquía. */
class UnescoController extends CatalogController
{
    public function search(Request $request, Library $library)
    {
        $this->canEdit($library);
        $request->validate(['q' => ['required', 'string', 'max:100']]);
        try {
            return response()->json(['results' => UnescoThesaurus::search($request->query('q'), app()->getLocale() === 'en' ? 'en' : 'es')]);
        } catch (\Throwable) {
            return response()->json(['results' => [], 'error' => __('catalog.unesco_error')], 502);
        }
    }

    public function add(Request $request, Library $library)
    {
        $this->canEdit($library);
        $uri = (string) $request->validate(['uri' => ['required', 'string', 'max:200']])['uri'];
        abort_unless(UnescoThesaurus::valid($uri), 422);
        try {
            $subject = Subject::importChain($library, UnescoThesaurus::chain($uri, app()->getLocale() === 'en' ? 'en' : 'es'));
        } catch (\Throwable) {
            return response()->json(['error' => __('catalog.unesco_error')], 502);
        }
        abort_unless($subject, 422);
        Audit::log('subject.unesco', $subject, ['code' => $subject->code], $library->id);

        return response()->json(['name' => $subject->name, 'path' => $subject->path()]);
    }
}
