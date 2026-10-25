<?php

declare(strict_types=1);

namespace Extensions\Report\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Report\Enums\ReportColumn;
use Extensions\Report\Enums\ReportTable;

#[Table(ReportTable::SETTINGS)]
#[Fillable(
    ReportColumn::SETTING_KEY,
    ReportColumn::SETTING_VALUE,
    ReportColumn::VERSION,
)]
#[Hidden]
final class ReportSetting extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public function settingKey(): string
    {
        $val = $this->get(ReportColumn::SETTING_KEY);

        return is_string($val) ? $val : '';
    }

    public function settingValue(): string
    {
        $val = $this->get(ReportColumn::SETTING_VALUE);

        return is_string($val) ? $val : '';
    }
}
