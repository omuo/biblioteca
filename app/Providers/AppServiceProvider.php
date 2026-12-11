<?php

namespace App\Providers;

use App\Enums\LibraryRole;
use App\Models\Library;
use App\Models\User;
use App\Support\Installation;
use App\Support\MailSettings;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Claves que caben en 1000 bytes (utf8mb4 = 4 bytes/carácter) por si el hosting no usa InnoDB.
        Schema::defaultStringLength(191);

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // El administrador general NO ve el catálogo salvo que sea miembro de la biblioteca.
        Gate::define('view-library', fn (User $u, Library $l) => $u->roleIn($l) !== null);
        Gate::define('edit-catalog', fn (User $u, Library $l) => $u->roleIn($l)?->canEdit() ?? false);
        Gate::define('manage-library', fn (User $u, Library $l) => $u->is_super_admin || $u->roleIn($l) === LibraryRole::Admin);

        if (Installation::isInstalled()) {
            MailSettings::apply();
        }
    }
}
