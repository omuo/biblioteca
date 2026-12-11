<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->after('name');
        });

        // Usuarios existentes: nombre de usuario provisional a partir de la parte local del correo.
        $taken = [];
        foreach (DB::table('users')->orderBy('id')->get(['id', 'email']) as $u) {
            $base = strtolower(preg_replace('/[^a-z0-9._-]/i', '', explode('@', $u->email)[0])) ?: 'usuario';
            $base = substr($base, 0, 40);
            $name = $base;
            for ($i = 2; in_array($name, $taken, true); $i++) {
                $name = $base.$i;
            }
            $taken[] = $name;
            DB::table('users')->where('id', $u->id)->update(['username' => $name]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unique('username');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
