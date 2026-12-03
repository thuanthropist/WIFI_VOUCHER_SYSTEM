<?php

namespace Tests\Unit;

use App\Support\Totp;
use PHPUnit\Framework\TestCase;

class TotpTest extends TestCase
{
    /** RFC 6238 appendix B, SHA-1, secret "12345678901234567890" (base32 below), 8 digits. */
    public function test_matches_rfc6238_vectors(): void
    {
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

        foreach ([59 => '94287082', 1111111109 => '07081804', 1234567890 => '89005924', 2000000000 => '69279037'] as $time => $expected) {
            $this->assertSame($expected, Totp::code($secret, intdiv($time, 30), 8));
        }
    }

    public function test_verify_allows_drift_and_refuses_reuse(): void
    {
        $secret = Totp::generateSecret();
        $this->assertSame(32, strlen($secret));

        $now = 1_700_000_000;
        $step = intdiv($now, 30);

        $this->assertSame($step, Totp::verify($secret, Totp::code($secret, $step), null, $now));
        $this->assertSame($step - 1, Totp::verify($secret, Totp::code($secret, $step - 1), null, $now));
        $this->assertNull(Totp::verify($secret, Totp::code($secret, $step - 3), null, $now));
        $this->assertNull(Totp::verify($secret, Totp::code($secret, $step), $step, $now)); // already used
        $this->assertNull(Totp::verify($secret, 'abc123', null, $now));
    }
}
