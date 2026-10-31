<?php

declare(strict_types=1);

namespace Extensions\Confession\Repositories;

use App\Enums\SortDirection;
use App\Repositories\BaseRepository;
use Extensions\Confession\Entities\Reaction;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ReactionTargetType;
use Extensions\Confession\Enums\ReactionType;

final class ReactionRepository extends BaseRepository
{
    protected function entityClass(): string
    {
        return Reaction::class;
    }

    public function findExisting(
        ReactionTargetType $targetType,
        int $targetId,
        ReactionType $reactionType,
        string $actorHash,
    ): ?Reaction {
        $entity = $this->query()
            ->where(ConfessionColumn::TARGET_TYPE, $targetType->value)
            ->where(ConfessionColumn::TARGET_ID, $targetId)
            ->where(ConfessionColumn::REACTION_TYPE, $reactionType->value)
            ->where(ConfessionColumn::ACTOR_HASH, $actorHash)
            ->first();

        return $entity instanceof Reaction ? $entity : null;
    }

    public function countBreakdownForTarget(ReactionTargetType $targetType, int $targetId): array
    {
        $items = $this->query()
            ->where(ConfessionColumn::TARGET_TYPE, $targetType->value)
            ->where(ConfessionColumn::TARGET_ID, $targetId)
            ->findAll();

        $counts = [];
        foreach (ReactionType::cases() as $case) {
            if ($case !== ReactionType::BOOKMARK) {
                $counts[$case->value] = 0;
            }
        }

        foreach ($items as $item) {
            if ($item instanceof Reaction) {
                $type = $item->reactionType();
                if (isset($counts[$type])) {
                    $counts[$type]++;
                }
            }
        }

        return $counts;
    }

    public function findBookmarkedConfessionIds(string $actorHash, int $limit = 50): array
    {
        $items = $this->query()
            ->where(ConfessionColumn::TARGET_TYPE, ReactionTargetType::CONFESSION->value)
            ->where(ConfessionColumn::REACTION_TYPE, ReactionType::BOOKMARK->value)
            ->where(ConfessionColumn::ACTOR_HASH, $actorHash)
            ->orderBy(ConfessionColumn::ID, SortDirection::DESC)
            ->limit(max(1, $limit))
            ->findAll();

        $ids = [];
        foreach ($items as $item) {
            if ($item instanceof Reaction) {
                $ids[] = $item->targetId();
            }
        }

        return array_values(array_unique($ids));
    }

    public function save(Reaction $reaction): Reaction
    {
        return $reaction->save();
    }

    public function delete(Reaction $reaction): bool
    {
        return $reaction->delete();
    }
}
