<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\RememberTokenRepositoryInterface;
use App\Entities\EntityCollection;
use App\Entities\UserRememberToken;
use App\Enums\RememberTokenColumn;

final class RememberTokenRepository extends BaseRepository implements RememberTokenRepositoryInterface
{
    protected function entityClass(): string
    {
        return UserRememberToken::class;
    }

    public function findBySelector(string $selector): ?UserRememberToken
    {
        $entity = $this->query()
            ->where(RememberTokenColumn::SELECTOR, $selector)
            ->first();

        return $entity instanceof UserRememberToken ? $entity : null;
    }

    public function findByUserId(int $userId): EntityCollection
    {
        return $this->query()
            ->where(RememberTokenColumn::USER_ID, $userId)
            ->findAll();
    }

    public function deleteBySelector(string $selector): void
    {
        $token = $this->findBySelector($selector);
        if ($token instanceof UserRememberToken) {
            $token->delete();
        }
    }

    public function deleteByUserId(int $userId): void
    {
        foreach ($this->findByUserId($userId) as $token) {
            if ($token instanceof UserRememberToken) {
                $token->delete();
            }
        }
    }

    public function save(UserRememberToken $token): UserRememberToken
    {
        return $token->save();
    }
}
