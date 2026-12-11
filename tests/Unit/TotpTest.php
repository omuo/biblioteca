<?php

namespace Tests\Unit;

use App\Support\Totp;
use PHPUnit\Framework\TestCase;

class TotpTest extends TestCase
{
    private const SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'; // "12345678901234567890"

    public function test_rfc6238_vector(): void
    {
        // RFC 6238: t=59 -> 94287082 (8 dígitos); los 6 últimos son 287082.
        $this->assertSame('287082', Totp::code(self::SECRET, Totp::step(59)));
        $this->assertSame('081804', Totp::code(self::SECRET, Totp::step(1111111109)));
    }

    public function test_base32_roundtrip(): void
    {
        $raw = random_bytes(20);
        $this->assertSame($raw, Totp::base32Decode(Totp::base32Encode($raw)));
    }

    public function test_verify_accepts_drift_and_blocks_replay(): void
    {
        $time = 1111111109;
        $code = Totp::code(self::SECRET, Totp::step($time));
        $step = Totp::verify(self::SECRET, $code, null, $time + 30);
        $this->assertSame(Totp::step($time), $step);
        $this->assertNull(Totp::verify(self::SECRET, $code, $step, $time));
        $this->assertNull(Totp::verify(self::SECRET, $code, null, $time + 120));
        $this->assertNull(Totp::verify(self::SECRET, 'abcdef', null, $time));
    }
}
