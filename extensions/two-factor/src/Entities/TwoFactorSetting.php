<?php

declare(strict_types=1);

namespace Extensions\TwoFactor\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\TwoFactor\Enums\TwoFactorColumn;
use Extensions\TwoFactor\Enums\TwoFactorTable;

#[Table(TwoFactorTable::SETTINGS)]
#[Fillable(
    TwoFactorColumn::SETTING_KEY,
    TwoFactorColumn::SETTING_VALUE,
)]
#[Hidden]
final class TwoFactorSetting extends BaseEntity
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
        $val = $this->get(TwoFactorColumn::SETTING_KEY);

        return is_string($val) ? $val : '';
    }

    public function settingValue(): string
    {
        $val = $this->get(TwoFactorColumn::SETTING_VALUE);

        return is_string($val) ? $val : '';
    }
}
