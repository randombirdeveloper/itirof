<?php

declare(strict_types=1);

namespace Extensions\TwoFactor\Services;

use App\Contracts\ConfigInterface;
use App\Enums\ConfigKey;

final readonly class TotpCipher
{
    private const string BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    private const int PERIOD = 30;
    private const int DIGITS = 6;

    public function __construct(
        private ConfigInterface $config,
    ) {}

    public function generateSecret(int $byteLength = 20): string
    {
        return $this->base32Encode(random_bytes(max(10, $byteLength)));
    }

    public function encryptSecret(string $base32Secret): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = sodium_crypto_secretbox($base32Secret, $nonce, $this->deriveKey());

        return base64_encode($nonce . $cipher);
    }

    public function decryptSecret(string $encodedCipher): ?string
    {
        $raw = base64_decode($encodedCipher, true);
        if (!is_string($raw) || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return null;
        }
        $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plain = sodium_crypto_secretbox_open($cipher, $nonce, $this->deriveKey());

        return is_string($plain) && $plain !== '' ? $plain : null;
    }

    public function currentWindow(?int $timestamp = null): int
    {
        $ts = $timestamp ?? time();

        return intdiv($ts, self::PERIOD);
    }

    public function codeForWindow(string $base32Secret, int $window): string
    {
        $binaryKey = $this->base32Decode($base32Secret);
        $counter = pack('N*', 0, $window);
        $hash = hash_hmac('sha1', $counter, $binaryKey, true);
        $offset = ord($hash[19]) & 0x0F;
        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF)
        ) % (10 ** self::DIGITS);

        return str_pad((string) $truncated, self::DIGITS, '0', STR_PAD_LEFT);
    }

    public function verifyCode(string $base32Secret, string $inputCode, int $lastUsedWindow = 0, ?int $timestamp = null): ?int
    {
        $normalized = preg_replace('/\D+/', '', $inputCode) ?? '';
        if (strlen($normalized) !== self::DIGITS) {
            return null;
        }

        $center = $this->currentWindow($timestamp);
        foreach ([$center - 1, $center, $center + 1] as $window) {
            if ($window <= $lastUsedWindow) {
                continue;
            }
            $expected = $this->codeForWindow($base32Secret, $window);
            if (hash_equals($expected, $normalized)) {
                return $window;
            }
        }

        return null;
    }

    public function otpauthUri(string $issuer, string $accountLabel, string $base32Secret): string
    {
        $safeIssuer = rawurlencode($issuer);
        $safeLabel = rawurlencode($issuer . ':' . $accountLabel);

        return sprintf(
            'otpauth://totp/%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d',
            $safeLabel,
            rawurlencode($base32Secret),
            $safeIssuer,
            self::DIGITS,
            self::PERIOD,
        );
    }

    private function deriveKey(): string
    {
        $rawKey = $this->config->getString(ConfigKey::APP_KEY, 'default-framework-twofactor-key-material');

        return hash('sha256', 'twofactor:' . $rawKey, true);
    }

    private function base32Encode(string $bytes): string
    {
        $bits = '';
        $len = strlen($bytes);
        for ($i = 0; $i < $len; $i++) {
            $bits .= str_pad(decbin(ord($bytes[$i])), 8, '0', STR_PAD_LEFT);
        }
        $output = '';
        foreach (str_split($bits, 5) as $chunk) {
            $index = (int) bindec(str_pad($chunk, 5, '0', STR_PAD_RIGHT));
            $output .= self::BASE32_ALPHABET[$index];
        }

        return $output;
    }

    private function base32Decode(string $base32): string
    {
        $clean = strtoupper((string) preg_replace('/[^A-Z2-7]/i', '', $base32));
        $bits = '';
        $len = strlen($clean);
        for ($i = 0; $i < $len; $i++) {
            $pos = strpos(self::BASE32_ALPHABET, $clean[$i]);
            if ($pos !== false) {
                $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
            }
        }
        $bytes = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $bytes .= chr((int) bindec($chunk));
            }
        }

        return $bytes;
    }
}
