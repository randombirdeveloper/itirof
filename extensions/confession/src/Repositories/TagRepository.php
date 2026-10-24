<?php

declare(strict_types=1);

namespace Extensions\Confession\Repositories;

use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Confession\Entities\ConfessionTag;
use Extensions\Confession\Entities\Tag;
use Extensions\Confession\Enums\ConfessionColumn;

final class TagRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return Tag::class;
    }

    public function findTrending(int $limit = 12): EntityCollection
    {
        return $this->query()
            ->orderBy(ConfessionColumn::USAGE_COUNT, SortDirection::DESC)
            ->findAll()
            ->slice(0, max(1, $limit));
    }

    public function findOrCreateBySlugAndName(string $slug, string $name): Tag
    {
        $existing = $this->query()->where(ConfessionColumn::SLUG, $slug)->first();
        if ($existing instanceof Tag) {
            $existing->set(ConfessionColumn::USAGE_COUNT, $existing->usageCount() + 1);

            return $existing->save();
        }

        return (new Tag([
            ConfessionColumn::SLUG->value => $slug,
            ConfessionColumn::NAME->value => $name,
            ConfessionColumn::USAGE_COUNT->value => 1,
        ]))->save();
    }

    public function attachToConfession(int $confessionId, int $tagId): ConfessionTag
    {
        $existing = ConfessionTag::where(ConfessionColumn::CONFESSION_ID, $confessionId)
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
