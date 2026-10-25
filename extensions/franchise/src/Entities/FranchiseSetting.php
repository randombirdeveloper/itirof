<?php

declare(strict_types=1);

namespace Extensions\Franchise\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Franchise\Enums\FranchiseColumn;
use Extensions\Franchise\Enums\FranchiseTable;

#[Table(FranchiseTable::SETTINGS)]
#[Fillable(
    FranchiseColumn::SETTING_KEY,
    FranchiseColumn::SETTING_VALUE,
)]
#[Hidden]
final class FranchiseSetting extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public function settingKey(): string
    {
        $val = $this->get(FranchiseColumn::SETTING_KEY);

        return is_string($val) ? $val : '';
    }

    public function settingValue(): string
    {
        $val = $this->get(FranchiseColumn::SETTING_VALUE);

        return is_string($val) ? $val : '';
    }
}
