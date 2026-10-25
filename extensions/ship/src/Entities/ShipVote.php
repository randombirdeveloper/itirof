<?php

declare(strict_types=1);

namespace Extensions\Ship\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Ship\Enums\ShipColumn;
use Extensions\Ship\Enums\ShipTable;

#[Table(ShipTable::VOTES)]
#[Fillable(
    ShipColumn::SHIP_ID,
    ShipColumn::VOTER_HASH,
    ShipColumn::VERSION,
)]
#[Hidden(ShipColumn::VOTER_HASH)]
final class ShipVote extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public function shipId(): int
    {
        $val = $this->get(ShipColumn::SHIP_ID);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function voterHash(): string
    {
        $val = $this->get(ShipColumn::VOTER_HASH);

        return is_string($val) ? $val : '';
    }
}
