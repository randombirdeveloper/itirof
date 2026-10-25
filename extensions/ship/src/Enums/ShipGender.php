<?php

declare(strict_types=1);

namespace Extensions\Ship\Enums;

enum ShipGender: string
{
    case MALE = 'male';
    case FEMALE = 'female';

    public function label(): string
    {
        return match ($this) {
            self::MALE => 'ext.ship.gender.male',
            self::FEMALE => 'ext.ship.gender.female',
        };
    }
}
