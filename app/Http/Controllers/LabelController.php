<?php

namespace App\Http\Controllers;

use App\Models\Copy;
use App\Models\Library;
use App\Support\Signature;
use Illuminate\Http\Request;

/** Tejuelos: etiquetas de lomo con la signatura, listas para imprimir. */
class LabelController extends CatalogController
{
    public function index(Request $request, Library $library)
    {
        $this->canView($library);
        $q = $library->copies()->with('edition.work.contributions.person')->orderBy('signature');
        if ($ids = array_filter((array) $request->query('copias'), 'is_numeric')) {
            $q->whereIn('id', $ids);
        } elseif ($work = (int) $request->query('obra')) {
            $q->whereHas('edition', fn ($e) => $e->where('work_id', $work));
        }
        $copies = $q->limit(600)->get();
        $labels = $copies->map(fn (Copy $c) => [
            'copy' => $c,
            'signature' => $c->signature ?: Signature::forWork($c->edition->work),
        ])->filter(fn ($l) => $l['signature'] !== '')->values();

        return view('catalog.labels', ['library' => $library, 'labels' => $labels]);
    }

    /** Rellena la signatura de los ejemplares que no la tienen. */
    public function fill(Library $library)
    {
        $this->canEdit($library);
        $n = 0;
        $library->copies()->where(fn ($q) => $q->whereNull('signature')->orWhere('signature', ''))
            ->with('edition.work.contributions.person')->each(function (Copy $c) use (&$n) {
                if ($sig = Signature::forWork($c->edition->work)) {
                    $c->forceFill(['signature' => $sig])->save();
                    $n++;
                }
            });

        return back()->with('status', __('catalog.signatures_filled', ['n' => $n]));
    }
}
