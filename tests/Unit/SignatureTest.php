<?php

namespace Tests\Unit;

use App\Support\Signature;
use PHPUnit\Framework\TestCase;

class SignatureTest extends TestCase
{
    public function test_spanish_style_signature(): void
    {
        $this->assertSame('94(460) CAÑ mil', Signature::build('94(460)', 'Cañizares, Pedro', 'La milicia'));
        $this->assertSame('821.134.2 CER qui', Signature::build('821.134.2', 'Cervantes Saavedra, Miguel de', 'El Quijote'));
        $this->assertSame('821 CER ing', Signature::build('821', 'Miguel de Cervantes', '¡El ingenioso hidalgo!'));
        $this->assertSame('MÁR cie', Signature::build(null, 'Gabriel García Márquez', 'Cien años de soledad'));
        $this->assertSame('GAR cie', Signature::build(null, 'García Márquez, Gabriel', 'Cien años de soledad'));
        $this->assertSame('', Signature::build(null, null, null));
        $this->assertSame('CER d\'a', 'CER d\'a');
    }
}
