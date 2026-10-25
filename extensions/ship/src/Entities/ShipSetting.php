<?php

declare(strict_types=1);

namespace Extensions\Ship\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Ship\Enums\ShipColumn;
use Extensions\Ship\Enums\ShipTable;

#[Table(ShipTable::SETTINGS)]
#[Fillable(
    ShipColumn::SETTING_KEY,
    ShipColumn::SETTING_VALUE,
    ShipColumn::VERSION,
)]
#[Hidden]
final class ShipSetting extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public function settingKey(): string
    {
        $val = $this->get(ShipColumn::SETTING_KEY);

        return is_string($val) ? $val : '';
    }

    public function settingValue(): string
    {
        $val = $this->get(ShipColumn::SETTING_VALUE);

        return is_string($val) ? $val : '';
    }
}
