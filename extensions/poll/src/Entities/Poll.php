<?php

declare(strict_types=1);

namespace Extensions\Poll\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use App\Entities\Relation;
use Extensions\Poll\Enums\PollColumn;
use Extensions\Poll\Enums\PollPageScope;
use Extensions\Poll\Enums\PollPlacement;
use Extensions\Poll\Enums\PollStatus;
use Extensions\Poll\Enums\PollTable;

#[Table(PollTable::POLLS)]
#[Fillable(
    PollColumn::SLUG,
    PollColumn::CONFESSION_ID,
    PollColumn::PLACEMENT,
    PollColumn::PAGE_SCOPE,
    PollColumn::STATUS,
    PollColumn::ALLOW_MULTIPLE,
    PollColumn::IS_PINNED,
    PollColumn::TOTAL_VOTES,
    PollColumn::SORT_ORDER,
    PollColumn::VERSION,
)]
#[Hidden]
final class Poll extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public function slug(): string
    {
        $raw = $this->get(PollColumn::SLUG);

        return is_string($raw) ? $raw : '';
    }

    public function confessionId(): ?int
    {
        $raw = $this->get(PollColumn::CONFESSION_ID);

        return is_numeric($raw) && (int) $raw > 0 ? (int) $raw : null;
    }

    public function placement(): PollPlacement
    {
        $raw = $this->get(PollColumn::PLACEMENT);
        if ($raw instanceof PollPlacement) {
            return $raw;
        }

        return is_string($raw) ? (PollPlacement::tryFrom($raw) ?? PollPlacement::SIDEBAR) : PollPlacement::SIDEBAR;
    }

    public function pageScope(): PollPageScope
    {
        $raw = $this->get(PollColumn::PAGE_SCOPE);
        if ($raw instanceof PollPageScope) {
            return $raw;
        }

        return is_string($raw) ? (PollPageScope::tryFrom($raw) ?? PollPageScope::ALL) : PollPageScope::ALL;
    }

    public function status(): PollStatus
    {
        $raw = $this->get(PollColumn::STATUS);
        if ($raw instanceof PollStatus) {
            return $raw;
        }

        return is_string($raw) ? (PollStatus::tryFrom($raw) ?? PollStatus::ACTIVE) : PollStatus::ACTIVE;
    }

    public function allowMultiple(): bool
    {
        return (bool) $this->get(PollColumn::ALLOW_MULTIPLE);
    }

    public function isPinned(): bool
    {
        return (bool) $this->get(PollColumn::IS_PINNED);
    }

    public function totalVotes(): int
    {
        $raw = $this->get(PollColumn::TOTAL_VOTES);

        return is_numeric($raw) ? max(0, (int) $raw) : 0;
    }

    public function sortOrder(): int
    {
        $raw = $this->get(PollColumn::SORT_ORDER);

        return is_numeric($raw) ? (int) $raw : 0;
    }

    public function translations(): Relation
    {
        return $this->hasMany(PollTranslation::class, PollColumn::POLL_ID, PollColumn::ID);
    }

    public function options(): Relation
    {
        return $this->hasMany(PollOption::class, PollColumn::POLL_ID, PollColumn::ID);
    }
}
