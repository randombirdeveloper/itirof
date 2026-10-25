<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Aimoderation\Enums\AimoderationColumn;
use Extensions\Aimoderation\Enums\AimoderationTable;

#[Table(AimoderationTable::SETTINGS)]
#[Fillable(
    AimoderationColumn::SETTING_KEY,
    AimoderationColumn::SETTING_VALUE,
    AimoderationColumn::VERSION,
)]
#[Hidden]
final class AimoderationSetting extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public function settingKey(): string
    {
        $val = $this->get(AimoderationColumn::SETTING_KEY);

        return is_string($val) ? $val : '';
    }

    public function settingValue(): string
    {
        $val = $this->get(AimoderationColumn::SETTING_VALUE);

        return is_string($val) ? $val : '';
    }
}
