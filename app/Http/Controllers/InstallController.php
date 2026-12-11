<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Audit;
use App\Support\EnvWriter;
use App\Support\Installation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Throwable;

class InstallController extends Controller
{
    public function show()
    {
        $checks = Installation::requirements();

        return view('install', ['checks' => $checks, 'ok' => ! in_array(false, $checks, true)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'app_url' => ['required', 'url:http,https', 'max:255'],
            'locale' => ['required', 'in:es,en'],
            'db_host' => ['required', 'string', 'max:255'],
            'db_port' => ['required', 'integer', 'between:1,65535'],
            'db_database' => ['required', 'string', 'max:64'],
            'db_username' => ['required', 'string', 'max:64'],
            'db_password' => ['nullable', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(config('biblioteca.password_min_length'))->letters()->numbers()],
        ]);

        if (in_array(false, Installation::requirements(), true)) {
            throw ValidationException::withMessages(['app_url' => __('app.install.requirements_failed')]);
        }

        // Conexión de instalación en memoria; solo se persiste en .env si todo va bien.
        $conn = config('biblioteca.install_connection');
        config(["database.connections.$conn" => array_merge(config("database.connections.$conn"), [
            'host' => $data['db_host'], 'port' => $data['db_port'], 'database' => $data['db_database'],
            'username' => $data['db_username'], 'password' => $data['db_password'] ?? '',
            'unix_socket' => '', 'url' => null,
        ])]);
        config(['database.default' => $conn]);
        DB::purge($conn);

        try {
            DB::connection($conn)->getPdo();
        } catch (Throwable $e) {
            throw ValidationException::withMessages(['db_host' => __('app.install.db_failed')]);
        }
        if (Schema::hasTable('users') || Schema::hasTable('migrations')) {
            throw ValidationException::withMessages(['db_database' => __('app.install.db_not_empty')]);
        }

        if (! Installation::acquire()) {
            abort(404);
        }

        try {
            Artisan::call('migrate', ['--force' => true]);
            $user = User::create([
                'name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'],
                'locale' => $data['locale'], 'is_super_admin' => true,
            ]);
            Audit::log('install.completed', $user, [], null, $user->id);
            EnvWriter::set([
                'APP_URL' => $data['app_url'], 'APP_LOCALE' => $data['locale'],
                'DB_CONNECTION' => $conn, 'DB_HOST' => $data['db_host'], 'DB_PORT' => (string) $data['db_port'],
                'DB_DATABASE' => $data['db_database'], 'DB_USERNAME' => $data['db_username'],
                'DB_PASSWORD' => $data['db_password'] ?? '',
            ]);
        } catch (Throwable $e) {
            report($e);
            Schema::dropAllTables(); // la base estaba vacía al empezar: se deja como estaba
            Installation::release();
            // El asistente solo es accesible antes de instalar; se muestra la causa para poder diagnosticar.
            $detail = str_replace($data['db_password'] ?? "\0", '***', $e::class.': '.$e->getMessage());
            throw ValidationException::withMessages(['db_host' => __('app.install.failed').' '.mb_substr($detail, 0, 500)]);
        }

        return redirect()->route('login')->with('status', __('app.install.done'));
    }
}
