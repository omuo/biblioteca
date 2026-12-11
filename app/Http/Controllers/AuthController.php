<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['login' => ['required', 'string', 'max:255'], 'password' => ['required', 'string']]);
        $login = trim($credentials['login']);
        $key = 'login:'.Str::lower($login).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['login' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)])]);
        }

        // Se puede entrar con el nombre de usuario o con el correo.
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        if (! Auth::attempt([$field => $login, 'password' => $credentials['password'], 'is_active' => true], false)) {
            RateLimiter::hit($key, 300);
            $known = User::where($field, $login)->first();
            Audit::log('auth.login_failed', null, ['login' => $login], null, $known?->id);
            throw ValidationException::withMessages(['login' => __('auth.failed')]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->forget('totp_ok');
        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->save();
        Audit::log('auth.login');

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Audit::log('auth.logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
