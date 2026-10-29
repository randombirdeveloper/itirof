<?php

declare(strict_types=1);

namespace Extensions\Backup\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Backup\Enums\BackupColumn;
use Extensions\Backup\Enums\BackupTable;

#[Table(BackupTable::SETTINGS)]
#[Fillable(
    BackupColumn::SETTING_KEY,
    BackupColumn::SETTING_VALUE,
)]
#[Hidden]
final class BackupSetting extends BaseEntity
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
        $val = $this->get(BackupColumn::SETTING_KEY);

        return is_string($val) ? $val : '';
    }

    public function settingValue(): string
    {
        $val = $this->get(BackupColumn::SETTING_VALUE);

        return is_string($val) ? $val : '';
    }
}
