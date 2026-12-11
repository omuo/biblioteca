<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsurePasswordFresh
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()->must_change_password) {
            return redirect()->route('profile.password')->with('warning', __('app.must_change_password'));
        }

        return $next($request);
    }
}
