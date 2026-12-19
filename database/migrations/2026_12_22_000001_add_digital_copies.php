<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('copies', function (Blueprint $table) {
            $table->string('medium', 10)->default('physical')->after('edition_id');
            $table->string('digital_source', 10)->nullable()->after('medium');
            $table->string('digital_location', 1000)->nullable()->after('digital_source');
            $table->string('file_format', 20)->nullable()->after('digital_location');
            $table->unsignedBigInteger('file_size')->nullable()->after('file_format');
            $table->string('file_sha256', 64)->nullable()->after('file_size');
            $table->string('file_path', 255)->nullable()->after('file_sha256');
            $table->string('file_name', 255)->nullable()->after('file_path');
            $table->index(['library_id', 'file_sha256']);
        });
    }

    public function down(): void
    {
        Schema::table('copies', function (Blueprint $table) {
            $table->dropIndex(['library_id', 'file_sha256']);
            $table->dropColumn(['medium', 'digital_source', 'digital_location', 'file_format', 'file_size', 'file_sha256', 'file_path', 'file_name']);
        });
    }
};
