<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use App\Security\CspNonce;
use PHPUnit\Framework\TestCase;

final class CspNonceTest extends TestCase
{
    public function test_get_generates_and_persists_valid_hex_nonce(): void
    {
        $nonce = new CspNonce();
        $first = $nonce->get();

        self::assertSame(32, strlen($first));
        self::assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $first);
        self::assertSame($first, $nonce->get());
    }

    public function test_set_overrides_nonce_and_reset_clears(): void
    {
        $nonce = new CspNonce();
        $nonce->set('custom-nonce-12345');

        self::assertSame('custom-nonce-12345', $nonce->get());

        $nonce->reset();
        $fresh = $nonce->get();

        self::assertNotSame('custom-nonce-12345', $fresh);
        self::assertSame(32, strlen($fresh));
    }
}

