<?php

declare(strict_types=1);

namespace Extensions\Confession\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionTable;

#[Table(ConfessionTable::REACTIONS)]
#[Fillable(
    ConfessionColumn::TARGET_TYPE,
    ConfessionColumn::TARGET_ID,
    ConfessionColumn::REACTION_TYPE,
    ConfessionColumn::ACTOR_HASH,
)]
#[Hidden(ConfessionColumn::ACTOR_HASH)]
final class Reaction extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function targetType(): string
    {
        $raw = $this->get(ConfessionColumn::TARGET_TYPE);

        return is_string($raw) ? $raw : '';
    }

    public function targetId(): int
    {
        $raw = $this->get(ConfessionColumn::TARGET_ID);

        return is_int($raw) ? $raw : (is_numeric($raw) ? (int) $raw : 0);
    }

    public function reactionType(): string
    {
        $raw = $this->get(ConfessionColumn::REACTION_TYPE);

        return is_string($raw) ? $raw : '';
    }

    public function actorHash(): string
    {
        $raw = $this->get(ConfessionColumn::ACTOR_HASH);

        return is_string($raw) ? $raw : '';
    }
}
