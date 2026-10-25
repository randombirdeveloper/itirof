<?php

declare(strict_types=1);

namespace Extensions\Confession\Repositories;

use App\Contracts\ConnectionInterface;
use App\Entities\EntityCollection;
use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Confession\Entities\ConfessionTag;
use Extensions\Confession\Entities\Tag;
use Extensions\Confession\Enums\ConfessionColumn;

final class TagRepository extends BaseRepository
{
    public function __construct(
        ?ConnectionInterface $connection = null,
        private readonly ConfessionTagRepository $confessionTags = new ConfessionTagRepository(),
    ) {
        parent::__construct($connection);
    }

    protected function entityClass(): string
    {
        return Tag::class;
    }

    public function findTrending(int $limit = 12): EntityCollection
    {
        return $this->query()
            ->orderBy(ConfessionColumn::USAGE_COUNT, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->findAll();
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

    public function findBySlug(string $slug): ?Tag
    {
        $entity = $this->query()->where(ConfessionColumn::SLUG, $slug)->first();

        return $entity instanceof Tag ? $entity : null;
    }

    public function findConfessionIdsByTagId(int $tagId): array
    {
        return $this->confessionTags->findConfessionIdsByTagId($tagId);
    }

    public function attachToConfession(int $confessionId, int $tagId): ConfessionTag
    {
        return $this->confessionTags->attach($confessionId, $tagId);
    }

    public function save(Tag $tag): Tag
    {
        return $tag->save();
    }
}
