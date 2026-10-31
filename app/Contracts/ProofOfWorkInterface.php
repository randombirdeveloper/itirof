<?php

declare(strict_types=1);

namespace App\Contracts;

interface ProofOfWorkInterface
{
    public function issueChallenge(int $difficulty = 3, int $ttlSeconds = 600): array;

    public function verifySolution(string $challenge, string $nonce): bool;
}
