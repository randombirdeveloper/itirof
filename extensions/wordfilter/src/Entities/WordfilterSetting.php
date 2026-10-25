<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Wordfilter\Enums\WordfilterColumn;
use Extensions\Wordfilter\Enums\WordfilterTable;

#[Table(WordfilterTable::SETTINGS)]
#[Fillable(
    WordfilterColumn::SETTING_KEY,
    WordfilterColumn::SETTING_VALUE,
)]
#[Hidden]
final class WordfilterSetting extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public static function usesOptimisticLock(): bool
    {
        return false;
    }

    public function settingKey(): string
    {
        $val = $this->get(WordfilterColumn::SETTING_KEY);

        return is_string($val) ? $val : '';
    }

    public function settingValue(): string
    {
        $val = $this->get(WordfilterColumn::SETTING_VALUE);

        return is_string($val) ? $val : '';
    }
}
