<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mapas (fase 4, parte 2). Una colección o serie de mapas es una "obra" de tipo map
     * y cada hoja o edición es una "edición" con escala, zona cubierta y número de hoja.
     */
    public function up(): void
    {
        Schema::table('editions', function (Blueprint $table) {
            $table->string('scale', 30)->nullable()->after('issue_number');
            $table->string('area')->nullable()->after('scale');
            $table->string('sheet_number', 30)->nullable()->after('area');
        });
    }

    public function down(): void
    {
        Schema::table('editions', fn (Blueprint $t) => $t->dropColumn(['scale', 'area', 'sheet_number']));
    }
};
