<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Exige TOTP verificado en esta sesión (o configurado, si todavía no lo tiene). */
class RequireTotp
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login');
        }
        if ($user->hasTotp() && ! $request->session()->get('totp_ok')) {
            return redirect()->route('2fa.challenge');
        }
        if (! $user->hasTotp() && $user->requiresTotp()) {
            return redirect()->route('2fa.setup');
        }

        return $next($request);
    }
}
