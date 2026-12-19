<?php

namespace Tests\Unit;

use App\Support\Languages;
use PHPUnit\Framework\TestCase;

class LanguagesTest extends TestCase
{
    public function test_normalises_to_two_letter_codes(): void
    {
        foreach (['spa' => 'es', 'ES' => 'es', 'Español' => 'es', 'espanol' => 'es', 'eng' => 'en', 'English' => 'en', 'fre' => 'fr', 'fra' => 'fr', 'cat' => 'ca', 'es-ES' => 'es', 'ger' => 'de'] as $in => $out) {
            $this->assertSame($out, Languages::normalize($in), $in);
        }
        $this->assertNull(Languages::normalize('  '));
        $this->assertSame('grc', Languages::normalize('grc'));
        $this->assertSame('spa', Languages::marc('es'));
        $this->assertSame('baq', Languages::marc('eus'));
        $this->assertSame('Español', Languages::name('spa', 'es'));
        $this->assertSame('Spanish', Languages::name('es', 'en'));
    }
}
