<?php

declare(strict_types=1);

namespace Extensions\Media\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Media\Enums\MediaColumn;
use Extensions\Media\Enums\MediaTable;

#[Table(MediaTable::SETTINGS)]
#[Fillable(
    MediaColumn::SETTING_KEY,
    MediaColumn::SETTING_VALUE,
)]
#[Hidden]
final class MediaSetting extends BaseEntity
{
    public static function usesTimestamps(): bool
    {
        return false;
    }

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
        $val = $this->get(MediaColumn::SETTING_KEY);

        return is_string($val) ? $val : '';
    }

    public function settingValue(): string
    {
        $val = $this->get(MediaColumn::SETTING_VALUE);

        return is_string($val) ? $val : '';
    }
}

