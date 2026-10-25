<?php

declare(strict_types=1);

namespace Extensions\Poll\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Poll\Enums\PollColumn;
use Extensions\Poll\Enums\PollTable;

#[Table(PollTable::POLL_TRANSLATIONS)]
#[Fillable(
    PollColumn::POLL_ID,
    PollColumn::LOCALE,
    PollColumn::QUESTION,
    PollColumn::DESCRIPTION,
    PollColumn::BADGE_LABEL,
)]
#[Hidden]
final class PollTranslation extends BaseEntity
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

    public function locale(): string
    {
        $raw = $this->get(PollColumn::LOCALE);

        return is_string($raw) ? $raw : 'en';
    }

    public function question(): string
    {
        $raw = $this->get(PollColumn::QUESTION);

        return is_string($raw) ? $raw : '';
    }

    public function description(): string
    {
        $raw = $this->get(PollColumn::DESCRIPTION);

        return is_string($raw) ? $raw : '';
    }

    public function badgeLabel(): string
    {
        $raw = $this->get(PollColumn::BADGE_LABEL);

        return is_string($raw) ? $raw : '';
    }
}
