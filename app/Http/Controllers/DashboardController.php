<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Reading;
use App\Models\Work;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $libraries = $user->libraries()->orderBy('name')->get();
        $ids = $libraries->pluck('id');

        // Totales por biblioteca y cifras generales para el panel de inicio.
        $counts = Work::whereIn('library_id', $ids)->selectRaw('library_id, count(*) as n')->groupBy('library_id')->pluck('n', 'library_id');
        $stats = [
            'works' => (int) $counts->sum(),
            'reading' => Reading::whereIn('library_id', $ids)->where('user_id', $user->id)->where('status', 'reading')->count(),
            'loans' => Loan::whereIn('library_id', $ids)->open()->count(),
            'maps' => Work::whereIn('library_id', $ids)->where('kind', 'map')->count(),
        ];

        return view('dashboard', ['libraries' => $libraries, 'counts' => $counts, 'stats' => $stats]);
    }
}
