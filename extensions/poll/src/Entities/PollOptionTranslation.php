<?php

declare(strict_types=1);

namespace Extensions\Poll\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Poll\Enums\PollColumn;
use Extensions\Poll\Enums\PollTable;

#[Table(PollTable::POLL_OPTION_TRANSLATIONS)]
#[Fillable(
    PollColumn::OPTION_ID,
    PollColumn::LOCALE,
    PollColumn::LABEL,
)]
#[Hidden]
final class PollOptionTranslation extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function optionId(): int
    {
        $raw = $this->get(PollColumn::OPTION_ID);

        return is_numeric($raw) ? (int) $raw : 0;
    }

    public function locale(): string
    {
        $raw = $this->get(PollColumn::LOCALE);

        return is_string($raw) ? $raw : 'en';
    }

    public function label(): string
    {
        $raw = $this->get(PollColumn::LABEL);

        return is_string($raw) ? $raw : '';
    }
}
