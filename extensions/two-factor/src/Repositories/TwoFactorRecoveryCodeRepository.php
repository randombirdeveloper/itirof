<?php

declare(strict_types=1);

namespace Extensions\TwoFactor\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\TwoFactor\Entities\TwoFactorRecoveryCode;
use Extensions\TwoFactor\Enums\TwoFactorColumn;

final class TwoFactorRecoveryCodeRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return TwoFactorRecoveryCode::class;
    }

    public function findUnusedForUser(int $userId): EntityCollection
    {
        return $this->query()
            ->where(TwoFactorColumn::USER_ID, $userId)
            ->where(TwoFactorColumn::IS_USED, 0)
            ->orderBy(TwoFactorColumn::ID, SortDirection::ASC)
            ->findAll();
    }

    public function countUnusedForUser(int $userId): int
    {
        return $this->query()
            ->where(TwoFactorColumn::USER_ID, $userId)
            ->where(TwoFactorColumn::IS_USED, 0)
            ->count();
    }

    public function countUnusedByUserIds(array $userIds): array
    {
        $ids = array_values(array_unique(array_filter($userIds, static fn(mixed $id): bool => is_int($id) && $id > 0)));
        if ($ids === []) {
            return [];
        }

        $counts = [];
        $rows = $this->query()
            ->whereIn(TwoFactorColumn::USER_ID, $ids)
            ->where(TwoFactorColumn::IS_USED, 0)
            ->findAll();
        foreach ($rows as $row) {
            if ($row instanceof TwoFactorRecoveryCode) {
                $uid = $row->userId();
                $counts[$uid] = ($counts[$uid] ?? 0) + 1;
            }
        }

        return $counts;
    }

    public function save(TwoFactorRecoveryCode $code): TwoFactorRecoveryCode
    {
        return $code->save();
    }

    public function deleteAllForUser(int $userId): void
    {
        $existing = $this->query()
            ->where(TwoFactorColumn::USER_ID, $userId)
            ->findAll();
        foreach ($existing as $row) {
            if ($row instanceof TwoFactorRecoveryCode) {
                $row->delete();
            }
        }
    }
}
