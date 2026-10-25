<?php

declare(strict_types=1);

namespace Extensions\Ship\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Ship\Enums\ShipColumn;
use Extensions\Ship\Enums\ShipTable;

#[Table(ShipTable::NAMES)]
#[Fillable(
    ShipColumn::GENDER,
    ShipColumn::NAME,
    ShipColumn::NORMALIZED_NAME,
    ShipColumn::POPULARITY_RANK,
    ShipColumn::IS_ACTIVE,
    ShipColumn::VERSION,
)]
#[Hidden]
final class ShipName extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public function gender(): string
    {
        $val = $this->get(ShipColumn::GENDER);

        return is_string($val) ? $val : 'male';
    }

    public function name(): string
    {
        $val = $this->get(ShipColumn::NAME);

        return is_string($val) ? $val : '';
    }

    public function normalizedName(): string
    {
        $val = $this->get(ShipColumn::NORMALIZED_NAME);

        return is_string($val) ? $val : '';
    }

    public function popularityRank(): int
    {
        $val = $this->get(ShipColumn::POPULARITY_RANK);

        return is_numeric($val) ? (int) $val : 1;
    }

    public function isActive(): bool
    {
        $val = $this->get(ShipColumn::IS_ACTIVE);

        return $val === 1 || $val === '1' || $val === true;
    }
}
