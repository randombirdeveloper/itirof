<?php

declare(strict_types=1);

namespace Extensions\Confession\Repositories;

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

    public function save(Reaction $reaction): Reaction
    {
        return $reaction->save();
    }

    public function delete(Reaction $reaction): bool
    {
        return $reaction->delete();
    }
}
