<?php

declare(strict_types=1);

namespace Extensions\Confession\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Confession\Enums\ConfessionColumn;
use Extensions\Confession\Enums\ConfessionTable;

#[Table(ConfessionTable::SETTING_TRANSLATIONS)]
#[Fillable(
    ConfessionColumn::SETTING_ID,
    ConfessionColumn::LOCALE,
    ConfessionColumn::VALUE_TEXT,
)]
#[Hidden]
final class SettingTranslation extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesTimestamps(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function settingId(): int
    {
        $raw = $this->get(ConfessionColumn::SETTING_ID);

        return is_int($raw) ? $raw : (is_numeric($raw) ? (int) $raw : 0);
    }

    public function locale(): string
    {
        $raw = $this->get(ConfessionColumn::LOCALE);

        return is_string($raw) ? $raw : 'en';
    }

    public function valueText(): string
    {
        $raw = $this->get(ConfessionColumn::VALUE_TEXT);

        return is_string($raw) ? $raw : '';
    }
}
