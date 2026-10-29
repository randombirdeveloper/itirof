<?php

declare(strict_types=1);

namespace Extensions\Notification\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Notification\Enums\NotificationColumn;
use Extensions\Notification\Enums\NotificationTable;

#[Table(NotificationTable::SETTINGS)]
#[Fillable(
    NotificationColumn::SETTING_KEY,
    NotificationColumn::SETTING_VALUE,
)]
#[Hidden]
final class NotificationSetting extends BaseEntity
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
        $val = $this->get(NotificationColumn::SETTING_KEY);

        return is_string($val) ? $val : '';
    }

    public function settingValue(): string
    {
        $val = $this->get(NotificationColumn::SETTING_VALUE);

        return is_string($val) ? $val : '';
    }
}

