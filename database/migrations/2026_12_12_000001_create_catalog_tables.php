<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catálogo (fase 2). Todas las tablas llevan library_id (inquilino).
     * Motor InnoDB forzado y claves cortas (<1000 bytes con utf8mb4) por si el hosting usa MyISAM por defecto.
     */
    public function up(): void
    {
        $t = function (Blueprint $table) {
            $table->engine = 'InnoDB';
        };

        Schema::create('locations', function (Blueprint $table) use ($t) {
            $t($table);
            $table->id();
            $table->foreignId('library_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) use ($t) {
            $t($table);
            $table->id();
            $table->foreignId('library_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
            $table->unique(['library_id', 'name']);
        });

        Schema::create('tags', function (Blueprint $table) use ($t) {
            $t($table);
            $table->id();
            $table->foreignId('library_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
            $table->unique(['library_id', 'name']);
        });

        Schema::create('people', function (Blueprint $table) use ($t) {
            $t($table);
            $table->id();
            $table->foreignId('library_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
            $table->unique(['library_id', 'name']);
        });

        Schema::create('works', function (Blueprint $table) use ($t) {
            $t($table);
            $table->id();
            $table->foreignId('library_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('original_title')->nullable();
            $table->string('subtitle')->nullable();
            $table->text('summary')->nullable();
            $table->string('series')->nullable();
            $table->string('series_volume', 30)->nullable();
            $table->string('language', 10)->nullable();
            $table->boolean('pending')->default(false); // ficha básica pendiente de catalogar
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['library_id', 'deleted_at']);
        });

        Schema::create('contributions', function (Blueprint $table) use ($t) {
            $t($table);
            $table->id();
            $table->foreignId('work_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->string('role', 20)->default('author');
            $table->unsignedSmallInteger('position')->default(0);
        });

        Schema::create('category_work', function (Blueprint $table) use ($t) {
            $t($table);
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_id')->constrained()->cascadeOnDelete();
            $table->primary(['category_id', 'work_id']);
        });

        Schema::create('tag_work', function (Blueprint $table) use ($t) {
            $t($table);
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_id')->constrained()->cascadeOnDelete();
            $table->primary(['tag_id', 'work_id']);
        });

        Schema::create('editions', function (Blueprint $table) use ($t) {
            $t($table);
            $table->id();
            $table->foreignId('library_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_id')->constrained()->cascadeOnDelete();
            $table->string('isbn', 20)->nullable();
            $table->string('publisher')->nullable();
            $table->string('place')->nullable();
            $table->string('published', 20)->nullable(); // año o fecha parcial, texto libre
            $table->string('edition_number', 50)->nullable();
            $table->string('format', 50)->nullable();
            $table->unsignedInteger('pages')->nullable();
            $table->string('dimensions', 50)->nullable();
            $table->string('cover_path')->nullable(); // relativo a storage/app/private
            $table->string('cover_url', 500)->nullable(); // origen, si se descargó
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['library_id', 'isbn']);
        });

        Schema::create('copies', function (Blueprint $table) use ($t) {
            $t($table);
            $table->id();
            $table->foreignId('library_id')->constrained()->cascadeOnDelete();
            $table->foreignId('edition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('condition', 20)->default('good');
            $table->string('availability', 20)->default('available'); // la fase 3 (préstamos) lo gestionará
            $table->date('acquired_on')->nullable();
            $table->string('acquired_from')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        foreach (['copies', 'editions', 'tag_work', 'category_work', 'contributions', 'works', 'people', 'tags', 'categories', 'locations'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
