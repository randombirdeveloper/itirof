<?php

declare(strict_types=1);

namespace Extensions\Feed\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Feed\Enums\FeedColumn;
use Extensions\Feed\Enums\FeedTable;

#[Table(FeedTable::SETTINGS)]
#[Fillable(
    FeedColumn::SETTING_KEY,
    FeedColumn::VALUE,
)]
#[Hidden]
final class FeedSetting extends BaseEntity
{
    public static function usesTimestamps(): bool
    {
        return true;
    }

    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function key(): string
    {
        $val = $this->get(FeedColumn::SETTING_KEY);

        return is_string($val) ? $val : '';
    }

    public function value(): ?string
    {
        $val = $this->get(FeedColumn::VALUE);

        return is_string($val) ? $val : null;
    }
}
