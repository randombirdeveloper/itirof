<?php

declare(strict_types=1);

namespace Extensions\Auth\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Auth\Enums\AuthColumn;
use Extensions\Auth\Enums\AuthTable;

#[Table(AuthTable::SETTINGS)]
#[Fillable(
    AuthColumn::SETTING_KEY,
    AuthColumn::SETTING_VALUE,
)]
#[Hidden]
final class AuthSetting extends BaseEntity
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
        $val = $this->get(AuthColumn::SETTING_KEY);

        return is_string($val) ? $val : '';
    }

    public function settingValue(): string
    {
        $val = $this->get(AuthColumn::SETTING_VALUE);

        return is_string($val) ? $val : '';
    }
}
