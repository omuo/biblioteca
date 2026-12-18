<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Revistas (fase 4, parte 1). Una revista es una "obra" de tipo magazine y cada número es una
     * "edición": así comparten ejemplares, préstamos, lecturas, papelera y exportación con los libros.
     */
    public function up(): void
    {
        Schema::table('works', function (Blueprint $table) {
            $table->string('kind', 10)->default('book')->after('library_id');
            $table->string('issn', 9)->nullable()->after('series_volume');
            $table->index(['library_id', 'kind']);
        });
        Schema::table('editions', function (Blueprint $table) {
            $table->string('volume', 30)->nullable()->after('edition_number');
            $table->string('issue_number', 30)->nullable()->after('volume');
        });
    }

    public function down(): void
    {
        Schema::table('editions', fn (Blueprint $t) => $t->dropColumn(['volume', 'issue_number']));
        Schema::table('works', function (Blueprint $t) {
            $t->dropIndex(['library_id', 'kind']);
            $t->dropColumn(['kind', 'issn']);
        });
    }
};
