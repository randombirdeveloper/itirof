<?php

declare(strict_types=1);

namespace Extensions\Confession\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Confession\Entities\Appeal;
use Extensions\Confession\Enums\ConfessionColumn;

final class AppealRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return Appeal::class;
    }

    public function findByTrackingCode(string $trackingCode): ?Appeal
    {
        $entity = $this->query()
            ->where(ConfessionColumn::TRACKING_CODE, $trackingCode)
            ->first();

        return $entity instanceof Appeal ? $entity : null;
    }

    public function save(Appeal $appeal): Appeal
    {
        return $appeal->save();
    }
}
