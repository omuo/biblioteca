<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use App\Support\MailSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Throwable;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $users = User::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('username', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('admin.users.index', compact('users', 'q'));
    }

    public function create()
    {
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        // Las cuentas de la papelera conservan su usuario y correo: avisar en vez de un «ya existe» confuso.
        $inTrash = User::onlyTrashed()
            ->where(fn ($q) => $q->where('username', (string) $request->input('username'))->orWhere('email', (string) $request->input('email')))
            ->first();
        if ($inTrash) {
            throw ValidationException::withMessages(['username' => __('app.users.in_trash', ['name' => $inTrash->name])]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'locale' => ['required', Rule::in(array_keys(config('biblioteca.locales')))],
            'is_super_admin' => ['boolean'],
            'invite' => ['boolean'],
            'password' => [Rule::requiredIf(! $request->boolean('invite')), 'nullable', PasswordRule::min(config('biblioteca.password_min_length'))->letters()->numbers()],
        ]);
        $invite = $request->boolean('invite');

        $user = User::create([
            'name' => $data['name'], 'username' => strtolower($data['username']), 'email' => $data['email'], 'locale' => $data['locale'],
            'is_super_admin' => $request->boolean('is_super_admin'),
            'password' => $invite ? Str::random(40) : $data['password'],
            'must_change_password' => ! $invite,
        ]);
        Audit::log('user.created', $user, ['super_admin' => $user->is_super_admin, 'invited' => $invite]);

        $msg = __('app.saved');
        if ($invite) {
            Audit::log('user.invited', $user);
            try {
                $status = Password::sendResetLink(['email' => $user->email]);
            } catch (Throwable $e) {
                report($e);
                $status = null;
                $detail = ' ['.MailSettings::describe($e).']';
            }
            if ($status !== Password::RESET_LINK_SENT) {
                // La cuenta ya existe; el administrador puede reintentar o dar una contraseña temporal.
                return redirect()->route('admin.users.edit', $user)->withErrors(['invite' => __('app.users.invite_failed').($detail ?? '')]);
            }
            $msg = __('app.users.invited');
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
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'locale' => ['required', Rule::in(array_keys(config('biblioteca.locales')))],
            'is_super_admin' => ['boolean'],
            'is_active' => ['boolean'],
        ]);
        $data['username'] = strtolower($data['username']);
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

    public function invite(User $user)
    {
        try {
            $status = Password::sendResetLink(['email' => $user->email]);
        } catch (Throwable $e) {
            report($e);
            $status = null;
            $detail = ' ['.MailSettings::describe($e).']';
        }
        if ($status !== Password::RESET_LINK_SENT) {
            return back()->withErrors(['invite' => __('app.users.invite_failed').($detail ?? '')]);
        }
        Audit::log('user.invited', $user);

        return back()->with('status', __('app.users.invited'));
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
