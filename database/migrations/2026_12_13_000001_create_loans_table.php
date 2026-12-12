<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Préstamos (fase 3). Un préstamo abierto = returned_on nulo. */
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('library_id')->constrained()->cascadeOnDelete();
            $table->foreignId('copy_id')->constrained()->cascadeOnDelete();
            $table->foreignId('borrower_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('borrower_name')->nullable(); // persona externa, o copia del nombre del miembro
            $table->date('lent_on');
            $table->date('due_on')->nullable();
            $table->date('returned_on')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['library_id', 'returned_on']);
            $table->index(['copy_id', 'returned_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
