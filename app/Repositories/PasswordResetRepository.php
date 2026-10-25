<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\PasswordResetRepositoryInterface;
use App\Entities\EntityCollection;
use App\Entities\PasswordResetToken;
use App\Enums\PasswordResetColumn;

final class PasswordResetRepository extends BaseRepository implements PasswordResetRepositoryInterface
{
    protected function entityClass(): string
    {
        return PasswordResetToken::class;
    }

    public function findByTokenHash(string $tokenHash): ?PasswordResetToken
    {
        $entity = $this->query()
            ->where(PasswordResetColumn::TOKEN_HASH, $tokenHash)
            ->first();

        return $entity instanceof PasswordResetToken ? $entity : null;
    }

    public function findByUserId(int $userId): EntityCollection
    {
        return $this->query()
            ->where(PasswordResetColumn::USER_ID, $userId)
            ->findAll();
    }

    public function save(PasswordResetToken $token): PasswordResetToken
    {
        return $token->save();
    }
}
