<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TwoFactorController;
use Illuminate\Support\Facades\Route;

// Asistente de instalación (se bloquea solo al terminar: ver EnsureInstalled).
Route::get('/instalar', [InstallController::class, 'show'])->name('install');
Route::post('/instalar', [InstallController::class, 'store'])->name('install.store');

Route::get('/idioma/{locale}', function (string $locale) {
    abort_unless(array_key_exists($locale, config('biblioteca.locales')), 404);
    session(['locale' => $locale]);

    return back();
})->name('locale');

Route::middleware('guest')->group(function () {
    Route::get('/entrar', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/entrar', [AuthController::class, 'login'])->middleware('throttle:20,1');
    Route::get('/recuperar', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/recuperar', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/recuperar/{token}', [PasswordResetController::class, 'form'])->name('password.reset');
    Route::post('/recuperar-clave', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});

// Autenticado, pero aún sin el segundo factor completo.
Route::middleware('auth')->group(function () {
    Route::post('/salir', [AuthController::class, 'logout'])->name('logout');
    Route::get('/2fa', [TwoFactorController::class, 'challenge'])->name('2fa.challenge');
    Route::post('/2fa', [TwoFactorController::class, 'verify'])->name('2fa.verify');
    Route::get('/2fa/activar', [TwoFactorController::class, 'setup'])->name('2fa.setup');
    Route::post('/2fa/activar', [TwoFactorController::class, 'confirm'])->name('2fa.confirm');
});

Route::middleware(['auth', 'totp'])->group(function () {
    Route::get('/perfil/clave', [ProfileController::class, 'password'])->name('profile.password');
    Route::put('/perfil/clave', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::middleware('fresh')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/perfil', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('/perfil/codigos', [TwoFactorController::class, 'regenerateCodes'])->name('2fa.codes');

        Route::get('/bibliotecas/{library}', [LibraryController::class, 'show'])->name('libraries.show');
        Route::post('/bibliotecas/{library}/miembros', [LibraryController::class, 'addMember'])->name('libraries.members.add');
        Route::put('/bibliotecas/{library}/miembros/{user}', [LibraryController::class, 'updateMember'])->name('libraries.members.update');
        Route::delete('/bibliotecas/{library}/miembros/{user}', [LibraryController::class, 'removeMember'])->name('libraries.members.remove');
        Route::get('/bibliotecas/{library}/auditoria', [LibraryController::class, 'audit'])->name('libraries.audit');

        Route::prefix('admin')->name('admin.')->middleware('super')->group(function () {
            Route::resource('users', Admin\UserController::class)->except('show')->parameters(['users' => 'user']);
            Route::post('users/{user}/invite', [Admin\UserController::class, 'invite'])->name('users.invite');
            Route::post('users/{user}/reset-totp', [Admin\UserController::class, 'resetTotp'])->name('users.reset-totp');
            Route::resource('libraries', Admin\LibraryController::class)->except('show')->parameters(['libraries' => 'library']);
            Route::get('settings', [Admin\SettingsController::class, 'edit'])->name('settings');
            Route::put('settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
            Route::post('settings/test-mail', [Admin\SettingsController::class, 'testMail'])->name('settings.test-mail');
            Route::get('audit', [Admin\AuditController::class, 'index'])->name('audit');
            Route::get('trash', [Admin\TrashController::class, 'index'])->name('trash');
            Route::post('trash/users/{id}', [Admin\TrashController::class, 'restoreUser'])->name('trash.users.restore');
            Route::post('trash/libraries/{id}', [Admin\TrashController::class, 'restoreLibrary'])->name('trash.libraries.restore');
        });
    });
});
