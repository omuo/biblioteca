<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogTrashController;
use App\Http\Controllers\CopyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EditionController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\UnescoController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\MarcController;
use App\Http\Controllers\OrganizeController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReadingController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\WorkController;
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
        Route::get('/bibliotecas/{library}/gestion', [LibraryController::class, 'manage'])->name('libraries.manage');
        Route::post('/bibliotecas/{library}/miembros', [LibraryController::class, 'addMember'])->name('libraries.members.add');
        Route::put('/bibliotecas/{library}/miembros/{user}', [LibraryController::class, 'updateMember'])->name('libraries.members.update');
        Route::delete('/bibliotecas/{library}/miembros/{user}', [LibraryController::class, 'removeMember'])->name('libraries.members.remove');
        Route::get('/bibliotecas/{library}/auditoria', [LibraryController::class, 'audit'])->name('libraries.audit');

        // Catálogo (fase 2). Los parámetros se resuelven a través de la biblioteca de la ruta (scopeBindings),
        // de modo que nunca se puede abrir un registro de otra biblioteca.
        Route::prefix('bibliotecas/{library}')->scopeBindings()->group(function () {
            Route::get('catalogo', [WorkController::class, 'index'])->name('works.index');
            Route::get('catalogo/importar', [ImportController::class, 'form'])->name('import');
            Route::get('catalogo/buscar', [ImportController::class, 'search'])->name('search');
            Route::post('catalogo/importar', [ImportController::class, 'preview'])->name('import.preview');
            Route::post('catalogo/importar/marc', [ImportController::class, 'previewMarc'])->name('import.marc');
            Route::post('catalogo/importar/guardar', [ImportController::class, 'store'])->name('import.store');
            Route::get('catalogo/nueva', [WorkController::class, 'create'])->name('works.create');
            Route::post('catalogo', [WorkController::class, 'store'])->name('works.store');
            Route::get('catalogo/{work}', [WorkController::class, 'show'])->name('works.show');
            Route::get('catalogo/{work}/marc', [MarcController::class, 'show'])->name('works.marc');
            Route::get('catalogo/{work}/marc.xml', [MarcController::class, 'work'])->name('works.marc.xml');
            Route::get('catalogo/{work}/editar', [WorkController::class, 'edit'])->name('works.edit');
            Route::put('catalogo/{work}', [WorkController::class, 'update'])->name('works.update');
            Route::delete('catalogo/{work}', [WorkController::class, 'destroy'])->name('works.destroy');

            Route::get('catalogo/{work}/ediciones/nueva', [EditionController::class, 'create'])->name('editions.create');
            Route::post('catalogo/{work}/ediciones', [EditionController::class, 'store'])->name('editions.store');
            Route::get('catalogo/{work}/ediciones/{edition}/editar', [EditionController::class, 'edit'])->name('editions.edit');
            Route::put('catalogo/{work}/ediciones/{edition}', [EditionController::class, 'update'])->name('editions.update');
            Route::delete('catalogo/{work}/ediciones/{edition}', [EditionController::class, 'destroy'])->name('editions.destroy');
            Route::get('portadas/{edition}', [EditionController::class, 'cover'])->name('editions.cover');

            Route::post('ediciones/{edition}/ejemplares', [CopyController::class, 'store'])->name('copies.store');
            Route::put('ejemplares/{copy}', [CopyController::class, 'update'])->name('copies.update');
            Route::get('ejemplares/{copy}/archivo', [CopyController::class, 'file'])->name('copies.file');
            Route::delete('ejemplares/{copy}', [CopyController::class, 'destroy'])->name('copies.destroy');

            Route::get('prestamos', [LoanController::class, 'index'])->name('loans.index');
            Route::post('ejemplares/{copy}/prestar', [LoanController::class, 'store'])->name('loans.store');
            Route::put('prestamos/{loan}', [LoanController::class, 'update'])->name('loans.update');
            Route::post('prestamos/{loan}/devolver', [LoanController::class, 'return'])->name('loans.return');

            Route::get('lecturas', [ReadingController::class, 'index'])->name('readings.index');
            Route::put('catalogo/{work}/lectura', [ReadingController::class, 'save'])->name('readings.save');
            Route::delete('catalogo/{work}/lectura', [ReadingController::class, 'destroy'])->name('readings.destroy');

            Route::post('etiquetas/generar', [LabelController::class, 'fill'])->name('labels.fill');
            Route::get('etiquetas', [LabelController::class, 'index'])->name('labels');
            Route::get('exportar/marc.{format}', [MarcController::class, 'library'])->whereIn('format', ['xml', 'mrc'])->name('export.marc');
            Route::get('exportar', [ExportController::class, 'show'])->name('export');
            Route::post('exportar', [ExportController::class, 'download'])->name('export.download');

            Route::get('organizar', [OrganizeController::class, 'index'])->name('organize');
            Route::post('ubicaciones', [OrganizeController::class, 'storeLocation'])->name('locations.store');
            Route::put('ubicaciones/{location}', [OrganizeController::class, 'updateLocation'])->name('locations.update');
            Route::delete('ubicaciones/{location}', [OrganizeController::class, 'destroyLocation'])->name('locations.destroy');
            Route::get('materias/unesco', [UnescoController::class, 'search'])->name('subjects.unesco');
            Route::post('materias/unesco', [UnescoController::class, 'add'])->name('subjects.unesco.add');
            Route::post('materias', [OrganizeController::class, 'storeSubject'])->name('subjects.store');
            Route::post('materias/importar', [OrganizeController::class, 'importSubjects'])->name('subjects.import');
            Route::put('materias/{subject}', [OrganizeController::class, 'updateSubject'])->name('subjects.update');
            Route::delete('materias/{subject}', [OrganizeController::class, 'destroySubject'])->name('subjects.destroy');
            Route::post('categorias', [OrganizeController::class, 'storeCategory'])->name('categories.store');
            Route::delete('categorias/{category}', [OrganizeController::class, 'destroyCategory'])->name('categories.destroy');

            Route::get('papelera', [CatalogTrashController::class, 'index'])->name('catalog.trash');
            Route::post('papelera/obras/{id}', [CatalogTrashController::class, 'restoreWork'])->name('catalog.trash.work');
            Route::post('papelera/ediciones/{id}', [CatalogTrashController::class, 'restoreEdition'])->name('catalog.trash.edition');
        });

        Route::prefix('admin')->name('admin.')->middleware('super')->group(function () {
            Route::resource('users', Admin\UserController::class)->except('show')->parameters(['users' => 'user']);
            Route::post('users/{user}/invite', [Admin\UserController::class, 'invite'])->name('users.invite');
            Route::post('users/{user}/reset-totp', [Admin\UserController::class, 'resetTotp'])->name('users.reset-totp');
            Route::resource('libraries', Admin\LibraryController::class)->except('show')->parameters(['libraries' => 'library']);
            Route::get('settings', [Admin\SettingsController::class, 'edit'])->name('settings');
            Route::put('settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
            Route::post('settings/test-isbn', [Admin\SettingsController::class, 'testIsbn'])->name('settings.test-isbn');
            Route::post('settings/test-mail', [Admin\SettingsController::class, 'testMail'])->name('settings.test-mail');
            Route::get('audit', [Admin\AuditController::class, 'index'])->name('audit');
            Route::get('trash', [Admin\TrashController::class, 'index'])->name('trash');
            Route::post('trash/users/{id}', [Admin\TrashController::class, 'restoreUser'])->name('trash.users.restore');
            Route::post('trash/libraries/{id}', [Admin\TrashController::class, 'restoreLibrary'])->name('trash.libraries.restore');
        });
    });
});
