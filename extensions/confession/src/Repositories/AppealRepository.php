<?php

declare(strict_types=1);

namespace Extensions\Confession\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Confession\Entities\Appeal;
use Extensions\Confession\Enums\AppealStatus;
use Extensions\Confession\Enums\ConfessionColumn;

final class AppealRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return Appeal::class;
    }

    public function findById(int $id): ?Appeal
    {
        $entity = $this->query()->find($id);

        return $entity instanceof Appeal ? $entity : null;
    }

    public function findByTrackingCode(string $trackingCode): ?Appeal
    {
        $entity = $this->query()
            ->where(ConfessionColumn::TRACKING_CODE, $trackingCode)
            ->first();

        return $entity instanceof Appeal ? $entity : null;
    }

    public function findRecentForAdmin(int $limit = 50, ?AppealStatus $status = null): EntityCollection
    {
        $query = $this->query()->orderBy(ConfessionColumn::ID, SortDirection::DESC);
        if ($status !== null) {
            $query->where(ConfessionColumn::STATUS, $status->value);
        }

        return $query->limit(max(1, $limit))->findAll();
    }

    public function save(Appeal $appeal): Appeal
    {
        return $appeal->save();
    }

    public function deleteById(int $id): bool
    {
        $entity = $this->findById($id);
        if ($entity === null) {
            return false;
        }

        return $entity->delete();
    }
}
