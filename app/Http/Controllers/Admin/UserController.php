<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $users = User::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('admin.users.index', compact('users', 'q'));
    }

    public function create()
    {
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'locale' => ['required', Rule::in(array_keys(config('biblioteca.locales')))],
            'is_super_admin' => ['boolean'],
            'invite' => ['boolean'],
            'password' => [Rule::requiredIf(! $request->boolean('invite')), 'nullable', PasswordRule::min(config('biblioteca.password_min_length'))->letters()->numbers()],
        ]);
        $invite = $request->boolean('invite');

        $user = User::create([
            'name' => $data['name'], 'email' => $data['email'], 'locale' => $data['locale'],
            'is_super_admin' => $request->boolean('is_super_admin'),
            'password' => $invite ? Str::random(40) : $data['password'],
            'must_change_password' => ! $invite,
        ]);
        Audit::log('user.created', $user, ['super_admin' => $user->is_super_admin, 'invited' => $invite]);

        $msg = __('app.saved');
        if ($invite) {
            $status = Password::sendResetLink(['email' => $user->email]);
            Audit::log('user.invited', $user);
            $msg = $status === Password::RESET_LINK_SENT ? __('app.users.invited') : __('app.users.invite_failed');
        }

        return redirect()->route('admin.users.index')->with('status', $msg);
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', ['user' => $user->load('libraries')]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'locale' => ['required', Rule::in(array_keys(config('biblioteca.locales')))],
            'is_super_admin' => ['boolean'],
            'is_active' => ['boolean'],
        ]);
        $data['is_super_admin'] = $request->boolean('is_super_admin');
        $data['is_active'] = $request->boolean('is_active');

        if ($user->isLastActiveSuperAdmin() && (! $data['is_super_admin'] || ! $data['is_active'])) {
            throw ValidationException::withMessages(['is_super_admin' => __('app.users.last_admin')]);
        }

        $user->fill($data);
        $changes = array_keys($user->getDirty());
        $user->save();
        Audit::log('user.updated', $user, ['fields' => $changes]);

        return redirect()->route('admin.users.index')->with('status', __('app.saved'));
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id || $user->isLastActiveSuperAdmin()) {
            throw ValidationException::withMessages(['user' => __('app.users.cannot_delete')]);
        }
        $user->delete();
        Audit::log('user.deleted', $user);

        return redirect()->route('admin.users.index')->with('status', __('app.trash.moved'));
    }

    /** Restablecimiento administrativo de TOTP: exige contraseña del admin y un motivo; queda auditado. */
    public function resetTotp(Request $request, User $user)
    {
        $data = $request->validate([
            'password' => ['required', 'current_password'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);
        abort_if($user->id === $request->user()->id, 403);

        $user->resetTotp();
        Audit::log('user.totp_reset', $user, ['reason' => $data['reason']]);

        return redirect()->route('admin.users.edit', $user)->with('status', __('app.users.totp_reset_done'));
    }
}
