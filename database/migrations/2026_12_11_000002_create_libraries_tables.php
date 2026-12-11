<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "libraries" es la clave de inquilino (tenant) del catálogo: las tablas de
     * la fase 2 (obras, ediciones, ejemplares, ubicaciones...) llevarán library_id.
     */
    public function up(): void
    {
        Schema::create('libraries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('library_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('library_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20); // admin | editor | reader
            $table->timestamps();
            $table->unique(['library_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_user');
        Schema::dropIfExists('libraries');
    }
};
