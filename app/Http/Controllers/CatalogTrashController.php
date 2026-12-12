<?php

namespace App\Http\Controllers;

use App\Models\Copy;
use App\Models\Edition;
use App\Models\Library;
use App\Models\Work;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;

class CatalogTrashController extends CatalogController
{
    public function index(Library $library)
    {
        $this->canEdit($library);

        return view('catalog.trash', [
            'library' => $library,
            'works' => $library->works()->onlyTrashed()->orderByDesc('deleted_at')->get(),
            'editions' => $library->editions()->onlyTrashed()->with('work')->whereHas('work', fn ($w) => $w->whereNull('deleted_at'))->get(),
        ]);
    }

    public function restoreWork(Library $library, int $id)
    {
        $this->canEdit($library);
        $work = $library->works()->onlyTrashed()->findOrFail($id);
        DB::transaction(function () use ($work) {
            $work->restore();
            $editions = Edition::onlyTrashed()->where('work_id', $work->id);
            $ids = $editions->pluck('id');
            Copy::onlyTrashed()->whereIn('edition_id', $ids)->restore();
            $editions->restore();
        });
        Audit::log('work.restored', $work, ['title' => $work->title], $library->id);

        return redirect()->route('works.show', [$library, $work])->with('status', __('catalog.restored'));
    }

    public function restoreEdition(Library $library, int $id)
    {
        $this->canEdit($library);
        $edition = $library->editions()->onlyTrashed()->findOrFail($id);
        abort_if($edition->work->trashed(), 404);
        Copy::onlyTrashed()->where('edition_id', $edition->id)->restore();
        $edition->restore();
        Audit::log('edition.restored', $edition, [], $library->id);

        return redirect()->route('works.show', [$library, $edition->work_id])->with('status', __('catalog.restored'));
    }
}
