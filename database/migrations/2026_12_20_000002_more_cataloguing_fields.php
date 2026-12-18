<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('works', function (Blueprint $table) {
            $table->string('country', 60)->nullable()->after('original_language');
            $table->string('audience', 60)->nullable()->after('genre');
            $table->text('awards')->nullable()->after('summary');
            $table->text('contents')->nullable()->after('awards');
        });
        Schema::table('editions', function (Blueprint $table) {
            $table->string('binding', 50)->nullable()->after('format');
            $table->string('oclc', 30)->nullable()->after('legal_deposit');
            $table->string('lccn', 30)->nullable()->after('oclc');
            $table->string('url', 500)->nullable()->after('lccn');
        });
        Schema::table('copies', function (Blueprint $table) {
            $table->string('acquisition_method', 30)->nullable()->after('acquired_from');
            $table->decimal('current_value', 10, 2)->nullable()->after('currency');
        });
    }

    public function down(): void
    {
        Schema::table('copies', fn (Blueprint $t) => $t->dropColumn(['acquisition_method', 'current_value']));
        Schema::table('editions', fn (Blueprint $t) => $t->dropColumn(['binding', 'oclc', 'lccn', 'url']));
        Schema::table('works', fn (Blueprint $t) => $t->dropColumn(['country', 'audience', 'awards', 'contents']));
    }
};
