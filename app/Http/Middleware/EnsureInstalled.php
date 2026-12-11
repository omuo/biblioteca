<?php

namespace App\Http\Middleware;

use App\Support\Installation;
use Closure;
use Illuminate\Http\Request;

class EnsureInstalled
{
    public function handle(Request $request, Closure $next)
    {
        $installed = Installation::isInstalled();
        $onInstaller = $request->is('instalar', 'instalar/*');

        if (! $installed && ! $onInstaller && ! $request->is('up')) {
            return redirect('/instalar');
        }
        if ($installed && $onInstaller) {
            abort(404); // asistente bloqueado tras la primera instalación
        }

        return $next($request);
    }
}
