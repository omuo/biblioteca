<?php

use App\Support\Languages;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Idioma de las obras a código ISO 639-1 de 2 letras (spa → es, eng → en, «Español» → es…). */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['language', 'original_language'] as $col) {
            DB::table('works')->whereNotNull($col)->select('id', $col)->orderBy('id')->chunkById(200, function ($rows) use ($col) {
                foreach ($rows as $r) {
                    $new = Languages::normalize($r->$col);
                    if ($new !== $r->$col) {
                        DB::table('works')->where('id', $r->id)->update([$col => $new]);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        // Irreversible: el valor original (spa, «Español»…) no se conserva.
    }
};
