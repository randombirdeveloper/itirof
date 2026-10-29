<?php

declare(strict_types=1);

namespace Extensions\TwoFactor\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\TwoFactor\Entities\TwoFactorSecret;
use Extensions\TwoFactor\Enums\TwoFactorColumn;

final class TwoFactorSecretRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return TwoFactorSecret::class;
    }

    public function findByUser(int $userId): ?TwoFactorSecret
    {
        $found = $this->query()
            ->where(TwoFactorColumn::USER_ID, $userId)
            ->first();

        return $found instanceof TwoFactorSecret ? $found : null;
    }

    public function findConfirmedByUser(int $userId): ?TwoFactorSecret
    {
        $found = $this->query()
            ->where(TwoFactorColumn::USER_ID, $userId)
            ->where(TwoFactorColumn::IS_CONFIRMED, 1)
            ->first();

        return $found instanceof TwoFactorSecret ? $found : null;
    }

    public function listConfirmed(int $limit = 50): EntityCollection
    {
        return $this->query()
            ->where(TwoFactorColumn::IS_CONFIRMED, 1)
            ->orderBy(TwoFactorColumn::ID, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->findAll();
    }

    public function countConfirmed(): int
    {
        return $this->query()
            ->where(TwoFactorColumn::IS_CONFIRMED, 1)
            ->count();
    }

    public function save(TwoFactorSecret $secret): TwoFactorSecret
    {
        return $secret->save();
    }

    public function deleteForUser(int $userId): void
    {
        $secret = $this->findByUser($userId);
        if ($secret !== null) {
            $secret->delete();
        }
    }
}
