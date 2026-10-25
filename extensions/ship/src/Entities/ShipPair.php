<?php

declare(strict_types=1);

namespace Extensions\Ship\Entities;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Entities\BaseEntity;
use Extensions\Ship\Enums\ShipColumn;
use Extensions\Ship\Enums\ShipStatus;
use Extensions\Ship\Enums\ShipTable;

#[Table(ShipTable::SHIPS)]
#[Fillable(
    ShipColumn::MALE_NAME_ID,
    ShipColumn::FEMALE_NAME_ID,
    ShipColumn::MALE_NAME_TEXT,
    ShipColumn::FEMALE_NAME_TEXT,
    ShipColumn::SHIP_NICKNAME,
    ShipColumn::NOTE,
    ShipColumn::COMPATIBILITY_SCORE,
    ShipColumn::VOTE_COUNT,
    ShipColumn::STATUS,
    ShipColumn::VERSION,
)]
#[Hidden]
final class ShipPair extends BaseEntity
{
    public static function usesSoftDeletes(): bool
    {
        return false;
    }

    public function maleNameId(): int
    {
        $val = $this->get(ShipColumn::MALE_NAME_ID);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function femaleNameId(): int
    {
        $val = $this->get(ShipColumn::FEMALE_NAME_ID);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function maleNameText(): string
    {
        $val = $this->get(ShipColumn::MALE_NAME_TEXT);

        return is_string($val) ? $val : '';
    }

    public function femaleNameText(): string
    {
        $val = $this->get(ShipColumn::FEMALE_NAME_TEXT);

        return is_string($val) ? $val : '';
    }

    public function shipNickname(): string
    {
        $val = $this->get(ShipColumn::SHIP_NICKNAME);

        return is_string($val) ? $val : '';
    }

    public function note(): string
    {
        $val = $this->get(ShipColumn::NOTE);

        return is_string($val) ? $val : '';
    }

    public function compatibilityScore(): int
    {
        $val = $this->get(ShipColumn::COMPATIBILITY_SCORE);

        return is_numeric($val) ? (int) $val : 80;
    }

    public function voteCount(): int
    {
        $val = $this->get(ShipColumn::VOTE_COUNT);

        return is_numeric($val) ? (int) $val : 0;
    }

    public function status(): string
    {
        $val = $this->get(ShipColumn::STATUS);

        return is_string($val) ? $val : ShipStatus::APPROVED->value;
    }
}
