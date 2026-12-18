<?php

namespace App\Http\Controllers;

use App\Models\Library;
use App\Models\Reading;
use App\Models\Work;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Lecturas (fase 3): fichas personales y privadas; cualquier miembro, también lectores, gestiona las suyas. */
class ReadingController extends CatalogController
{
    public function index(Request $request, Library $library)
    {
        $this->canView($library);
        $status = $request->query('estado');
        $readings = Reading::where('library_id', $library->id)->where('user_id', $request->user()->id)
            ->when(in_array($status, Reading::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->with('work.contributions.person')->latest('updated_at')->paginate(30)->withQueryString();
        $counts = Reading::where('library_id', $library->id)->where('user_id', $request->user()->id)
            ->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('readings.index', ['library' => $library, 'readings' => $readings, 'status' => $status, 'counts' => $counts]);
    }

    public function save(Request $request, Library $library, Work $work)
    {
        $this->canView($library);
        $data = $request->validate([
            'status' => ['required', Rule::in(Reading::STATUSES)],
            'started_on' => ['nullable', 'date'],
            'finished_on' => ['nullable', 'date', Rule::when($request->filled('started_on'), ['after_or_equal:started_on'])],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ]);
        // Al marcar como leído sin fecha, se anota hoy; el estado «quiero leerlo» no lleva fechas.
        if ($data['status'] === 'read' && empty($data['finished_on'])) {
            $data['finished_on'] = today()->format('Y-m-d');
        }
        if ($data['status'] === 'reading' && empty($data['started_on'])) {
            $data['started_on'] = today()->format('Y-m-d');
        }
        if ($data['status'] === 'want') {
            $data['started_on'] = $data['finished_on'] = null;
        }

        $reading = Reading::where('user_id', $request->user()->id)->where('work_id', $work->id)->first() ?? new Reading;
        $reading->user_id = $request->user()->id;
        $reading->work_id = $work->id;
        $reading->library_id = $library->id;
        $reading->fill($data)->save();
        // Es privado: no se registra el contenido de las notas.
        Audit::log('reading.saved', $reading, ['status' => $data['status']], $library->id);

        return back()->with('status', __('app.saved'));
    }

    public function destroy(Request $request, Library $library, Work $work)
    {
        $this->canView($library);
        Reading::where('user_id', $request->user()->id)->where('work_id', $work->id)->where('library_id', $library->id)->delete();

        return back()->with('status', __('readings.removed'));
    }
}
