<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $action = trim((string) $request->query('action'));
        $logs = AuditLog::with(['user', 'library'])
            ->when($action !== '', fn ($q) => $q->where('action', 'like', $action.'%'))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.audit', ['logs' => $logs, 'library' => null, 'action' => $action]);
    }
}
