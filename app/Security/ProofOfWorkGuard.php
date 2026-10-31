<?php

declare(strict_types=1);

namespace App\Security;

use App\Config\ConfigRepository;
use App\Contracts\ConfigInterface;
use App\Contracts\ProofOfWorkInterface;
use App\Enums\ConfigKey;

final readonly class ProofOfWorkGuard implements ProofOfWorkInterface
{
    public function __construct(
        private ConfigInterface $config = new ConfigRepository(),
    ) {}

    public function issueChallenge(int $difficulty = 3, int $ttlSeconds = 600): array
    {
        $diff = max(1, min(5, $difficulty));
        $expiresAt = time() + max(60, $ttlSeconds);
        $seed = bin2hex(random_bytes(12));
        $payload = $seed . ':' . $expiresAt . ':' . $diff;
        $sig = hash_hmac('sha256', $payload, $this->signingKey());

        return [
            'challenge' => $payload . '.' . $sig,
            'difficulty' => $diff,
            'expires_at' => $expiresAt,
        ];
    }

    public function verifySolution(string $challenge, string $nonce): bool
    {
        $cleanChallenge = trim($challenge);
        $cleanNonce = trim($nonce);
        if ($cleanChallenge === '' || $cleanNonce === '' || strlen($cleanNonce) > 64) {
            return false;
        }
        $parts = explode('.', $cleanChallenge, 2);
        if (count($parts) !== 2) {
            return false;
        }
        [$payload, $sig] = $parts;
        $expectedSig = hash_hmac('sha256', $payload, $this->signingKey());
        if (!hash_equals($expectedSig, $sig)) {
            return false;
        }
        $segments = explode(':', $payload);
        if (count($segments) !== 3 || !ctype_digit($segments[1]) || !ctype_digit($segments[2])) {
            return false;
        }
        $expiresAt = (int) $segments[1];
        $diff = (int) $segments[2];
        if ($diff < 1 || $diff > 5 || time() > $expiresAt) {
            return false;
        }
        $digest = hash('sha256', $payload . ':' . $cleanNonce);

        return str_starts_with($digest, str_repeat('0', $diff));
    }

    public function solveChallenge(string $challenge): string
    {
        $parts = explode('.', trim($challenge), 2);
        $payload = $parts[0];
        $segments = explode(':', $payload);
        $diff = isset($segments[2]) && ctype_digit($segments[2]) ? max(1, min(5, (int) $segments[2])) : 1;
        $prefix = str_repeat('0', $diff);
        for ($i = 0; $i < 5_000_000; $i++) {
            $candidate = (string) $i;
            if (str_starts_with(hash('sha256', $payload . ':' . $candidate), $prefix)) {
                return $candidate;
            }
        }

        return '0';
    }

    private function signingKey(): string
    {
        $raw = trim($this->config->getString(ConfigKey::APP_KEY, ''));

        return hash_hkdf('sha256', $raw !== '' ? $raw : 'pow-fallback-key-v1', 32, 'pow-challenge-v1');
    }
}
