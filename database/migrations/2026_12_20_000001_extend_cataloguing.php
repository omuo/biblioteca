<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Catalogación ampliada: más datos de obra, edición y ejemplar, y un tesauro de materias. */
    public function up(): void
    {
        Schema::table('works', function (Blueprint $table) {
            $table->string('genre', 100)->nullable()->after('language');
            $table->string('original_language', 10)->nullable()->after('genre');
            $table->string('first_published', 20)->nullable()->after('original_language');
            $table->string('dewey', 40)->nullable()->after('first_published');
            $table->string('udc', 60)->nullable()->after('dewey');
        });

        Schema::table('editions', function (Blueprint $table) {
            $table->string('illustrations', 100)->nullable()->after('dimensions');
            $table->unsignedInteger('weight_g')->nullable()->after('illustrations');
            $table->string('printing', 50)->nullable()->after('edition_number');
            $table->string('legal_deposit', 40)->nullable()->after('isbn');
        });

        Schema::table('copies', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->nullable()->after('acquired_from');
            $table->string('currency', 3)->nullable()->after('price');
            $table->string('signature', 60)->nullable()->after('currency');
            $table->string('inventory_number', 40)->nullable()->after('signature');
            $table->string('barcode', 40)->nullable()->after('inventory_number');
            $table->string('inscription')->nullable()->after('barcode');
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('library_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->string('name', 200);
            $table->string('scheme', 20)->default('own');
            $table->string('code', 60)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->unique(['library_id', 'scheme', 'name']);
        });

        Schema::create('subject_work', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_id')->constrained()->cascadeOnDelete();
            $table->primary(['subject_id', 'work_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subject_work');
        Schema::dropIfExists('subjects');
        Schema::table('copies', fn (Blueprint $t) => $t->dropColumn(['price', 'currency', 'signature', 'inventory_number', 'barcode', 'inscription']));
        Schema::table('editions', fn (Blueprint $t) => $t->dropColumn(['illustrations', 'weight_g', 'printing', 'legal_deposit']));
        Schema::table('works', fn (Blueprint $t) => $t->dropColumn(['genre', 'original_language', 'first_published', 'dewey', 'udc']));
    }
};
