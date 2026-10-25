<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Entities\EntityCollection;
use App\Entities\PasswordResetToken;

interface PasswordResetRepositoryInterface
{
    public function findByTokenHash(string $tokenHash): ?PasswordResetToken;

    public function findByUserId(int $userId): EntityCollection;

    public function save(PasswordResetToken $token): PasswordResetToken;
}
