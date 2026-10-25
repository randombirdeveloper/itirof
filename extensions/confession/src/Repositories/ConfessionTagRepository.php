<?php

declare(strict_types=1);

namespace Extensions\Confession\Repositories;

use App\Repositories\BaseRepository;
use Extensions\Confession\Entities\ConfessionTag;
use Extensions\Confession\Enums\ConfessionColumn;

final class ConfessionTagRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return ConfessionTag::class;
    }

    public function attach(int $confessionId, int $tagId): ConfessionTag
    {
        $existing = $this->query()
            ->where(ConfessionColumn::CONFESSION_ID, $confessionId)
            ->where(ConfessionColumn::TAG_ID, $tagId)
            ->first();

        if ($existing instanceof ConfessionTag) {
            return $existing;
        }

        return (new ConfessionTag([
            ConfessionColumn::CONFESSION_ID->value => $confessionId,
            ConfessionColumn::TAG_ID->value => $tagId,
        ]))->save();
    }
}
