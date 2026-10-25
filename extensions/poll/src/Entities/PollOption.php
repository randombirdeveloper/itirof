<?php

declare(strict_types=1);

namespace Extensions\Poll\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use App\Entities\Relation;
use Extensions\Poll\Enums\PollColumn;
use Extensions\Poll\Enums\PollTable;

#[Table(PollTable::POLL_OPTIONS)]
#[Fillable(
    PollColumn::POLL_ID,
    PollColumn::VOTE_COUNT,
    PollColumn::SORT_ORDER,
    PollColumn::VERSION,
)]
#[Hidden]
final class PollOption extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public function pollId(): int
    {
        $raw = $this->get(PollColumn::POLL_ID);

        return is_numeric($raw) ? (int) $raw : 0;
    }

    public function voteCount(): int
    {
        $raw = $this->get(PollColumn::VOTE_COUNT);

        return is_numeric($raw) ? max(0, (int) $raw) : 0;
    }

    public function sortOrder(): int
    {
        $raw = $this->get(PollColumn::SORT_ORDER);

        return is_numeric($raw) ? (int) $raw : 0;
    }

    public function translations(): Relation
    {
        return $this->hasMany(PollOptionTranslation::class, PollColumn::OPTION_ID, PollColumn::ID);
    }
}
