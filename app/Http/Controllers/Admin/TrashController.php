<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Library;
use App\Models\User;
use App\Support\Audit;

class TrashController extends Controller
{
    public function index()
    {
        return view('admin.trash', [
            'users' => User::onlyTrashed()->orderBy('name')->get(),
            'libraries' => Library::onlyTrashed()->orderBy('name')->get(),
        ]);
    }

    public function restoreUser(int $id)
    {
        $user = User::onlyTrashed()->findOrFail($id);
        $user->restore();
        Audit::log('user.restored', $user);

        return back()->with('status', __('app.trash.restored'));
    }

    public function restoreLibrary(int $id)
    {
        $library = Library::onlyTrashed()->findOrFail($id);
        $library->restore();
        Audit::log('library.restored', $library, [], $library->id);

        return back()->with('status', __('app.trash.restored'));
    }
}
