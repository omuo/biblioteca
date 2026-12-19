<?php

namespace App\Http\Controllers;

use App\Models\Library;
use App\Models\Work;
use App\Support\Audit;
use App\Support\Marc;
use Illuminate\Support\Str;

/** Vista y descarga de registros MARC 21 (MARCXML e ISO 2709). */
class MarcController extends CatalogController
{
    public function show(\Illuminate\Http\Request $request, Library $library, Work $work)
    {
        $this->canView($library);
        $records = Marc::recordsFor($library, $work);

        return view($request->boolean('parcial') ? 'catalog.marc-modal' : 'catalog.marc', ['library' => $library, 'work' => $work, 'records' => $records]);
    }

    public function work(Library $library, Work $work)
    {
        $this->canView($library);
        $xml = Marc::xml(Marc::recordsFor($library, $work));

        return response($xml, 200, ['Content-Type' => 'application/marcxml+xml; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="'.Str::slug($work->title).'.xml"']);
    }

    public function library(Library $library, string $format)
    {
        $this->canView($library);
        $works = $library->works()->orderBy('id');
        $name = 'biblioteca-'.Str::slug($library->name).'-'.now()->format('Y-m-d').'.'.$format;
        Audit::log('catalog.exported_marc', null, ['format' => $format], $library->id);

        return response()->streamDownload(function () use ($library, $works, $format) {
            if ($format === 'xml') {
                echo Marc::xmlHeader();
            }
            $works->with('editions')->chunkById(100, function ($chunk) use ($library, $format) {
                foreach ($chunk as $work) {
                    $recs = Marc::recordsFor($library, $work);
                    echo $format === 'xml' ? Marc::xmlBody($recs) : Marc::mrc($recs);
                }
            });
            if ($format === 'xml') {
                echo "</collection>\n";
            }
        }, $name, ['Content-Type' => $format === 'xml' ? 'application/marcxml+xml' : 'application/marc']);
    }
}
