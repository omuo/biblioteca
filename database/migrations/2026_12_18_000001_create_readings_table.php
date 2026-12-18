<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Lecturas (fase 3): una ficha personal y privada por usuario y obra. */
    public function up(): void
    {
        Schema::create('readings', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('library_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20); // want | reading | read | abandoned
            $table->date('started_on')->nullable();
            $table->date('finished_on')->nullable();
            $table->unsignedTinyInteger('rating')->nullable(); // 1-5
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'work_id']);
            $table->index(['library_id', 'user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('readings');
    }
};
