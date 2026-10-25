<?php

declare(strict_types=1);

namespace Extensions\Poll\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Poll\Enums\PollColumn;
use Extensions\Poll\Enums\PollTable;

#[Table(PollTable::POLL_VOTES)]
#[Fillable(
    PollColumn::POLL_ID,
    PollColumn::OPTION_ID,
    PollColumn::VOTER_FINGERPRINT,
)]
#[Hidden(PollColumn::VOTER_FINGERPRINT)]
final class PollVote extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function pollId(): int
    {
        $raw = $this->get(PollColumn::POLL_ID);

        return is_numeric($raw) ? (int) $raw : 0;
    }

    public function optionId(): int
    {
        $raw = $this->get(PollColumn::OPTION_ID);

        return is_numeric($raw) ? (int) $raw : 0;
    }

    public function voterFingerprint(): string
    {
        $raw = $this->get(PollColumn::VOTER_FINGERPRINT);

        return is_string($raw) ? $raw : '';
    }
}
