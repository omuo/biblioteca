<?php

namespace App\Http\Controllers;

use App\Models\Library;
use App\Support\Audit;
use App\Support\CatalogExport;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ExportController extends CatalogController
{
    public function show(Library $library)
    {
        $this->canView($library);

        return view('catalog.export', ['library' => $library, 'zip' => class_exists(\ZipArchive::class)]);
    }

    public function download(Request $request, Library $library)
    {
        $this->canView($library);
        abort_unless(class_exists(\ZipArchive::class), 501);
        $data = $request->validate(['delimiter' => ['required', 'in:;,comma']]);
        $delimiter = $data['delimiter'] === 'comma' ? ',' : ';';

        $path = CatalogExport::build($library, $delimiter);
        Audit::log('catalog.exported', null, [], $library->id);
        $name = 'biblioteca-'.Str::slug($library->name).'-'.now()->format('Y-m-d').'.zip';

        return response()->download($path, $name, ['Content-Type' => 'application/zip'])->deleteFileAfterSend(true);
    }
}
