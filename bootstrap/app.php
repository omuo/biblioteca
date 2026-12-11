<?php

use App\Http\Middleware\EnsureInstalled;
use App\Http\Middleware\EnsurePasswordFresh;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\RequireTotp;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Support\EnvWriter;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

require_once __DIR__.'/../app/Support/EnvWriter.php';
EnvWriter::ensureAppKey(dirname(__DIR__));

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SecurityHeaders::class], prepend: [EnsureInstalled::class]);
        // SetLocale necesita la sesión iniciada y el usuario resuelto.
        $middleware->web(append: [SetLocale::class]);
        // Las contraseñas pueden llevar espacios en los extremos: no se recortan.
        $middleware->trimStrings(except: ['password', 'password_confirmation', 'current_password', 'mail_password', 'db_password']);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->alias([
            'totp' => RequireTotp::class,
            'fresh' => EnsurePasswordFresh::class,
            'super' => EnsureSuperAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
