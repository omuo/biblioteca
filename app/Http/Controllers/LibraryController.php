<?php

namespace App\Http\Controllers;

use App\Enums\LibraryRole;
use App\Models\AuditLog;
use App\Models\Library;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LibraryController extends Controller
{
    /** Ficha de la biblioteca. En la fase 2 aquí vivirá el catálogo. */
    public function show(Request $request, Library $library)
    {
        $user = $request->user();
        abort_unless(Gate::allows('view-library', $library) || Gate::allows('manage-library', $library), 403);

        return view('libraries.show', [
            'library' => $library,
            'role' => $user->roleIn($library),
            'members' => Gate::allows('manage-library', $library) ? $library->members()->orderBy('name')->get() : collect(),
            'roles' => LibraryRole::cases(),
        ]);
    }

    public function addMember(Request $request, Library $library)
    {
        Gate::authorize('manage-library', $library);
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'role' => ['required', Rule::enum(LibraryRole::class)],
        ]);
        $user = User::where('username', trim($data['username']))->where('is_active', true)->first();
        if (! $user) {
            throw ValidationException::withMessages(['username' => __('app.members.not_found')]);
        }
        if ($library->members()->where('users.id', $user->id)->exists()) {
            throw ValidationException::withMessages(['username' => __('app.members.already')]);
        }
        $library->members()->attach($user->id, ['role' => $data['role']]);
        Audit::log('member.added', $user, ['role' => $data['role']], $library->id);

        return back()->with('status', __('app.saved'));
    }

    public function updateMember(Request $request, Library $library, User $user)
    {
        Gate::authorize('manage-library', $library);
        $data = $request->validate(['role' => ['required', Rule::enum(LibraryRole::class)]]);
        $this->guardLastAdmin($library, $user, $data['role']);
        $library->members()->updateExistingPivot($user->id, ['role' => $data['role']]);
        Audit::log('member.role_changed', $user, ['role' => $data['role']], $library->id);

        return back()->with('status', __('app.saved'));
    }

    public function removeMember(Library $library, User $user)
    {
        Gate::authorize('manage-library', $library);
        $this->guardLastAdmin($library, $user, null);
        $library->members()->detach($user->id);
        Audit::log('member.removed', $user, [], $library->id);

        return back()->with('status', __('app.saved'));
    }

    private function guardLastAdmin(Library $library, User $user, ?string $newRole): void
    {
        $isAdmin = $library->members()->where('users.id', $user->id)->wherePivot('role', LibraryRole::Admin->value)->exists();
        $others = $library->members()->wherePivot('role', LibraryRole::Admin->value)->where('users.id', '!=', $user->id)->exists();
        if ($isAdmin && ! $others && $newRole !== LibraryRole::Admin->value) {
            throw ValidationException::withMessages(['role' => __('app.members.last_admin')]);
        }
    }

    public function audit(Request $request, Library $library)
    {
        Gate::authorize('manage-library', $library);
        $logs = AuditLog::with('user')->where('library_id', $library->id)->latest('id')->paginate(50);

        return view('admin.audit', ['logs' => $logs, 'library' => $library]);
    }
}
