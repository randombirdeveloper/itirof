<?php

declare(strict_types=1);

namespace Extensions\Ship\Enums;

enum ShipTable: string
{
    case NAMES = 'sh_names';
    case SHIPS = 'sh_ships';
    case VOTES = 'sh_votes';
    case SETTINGS = 'sh_settings';

    public function label(): string
    {
        return $this->value;
    }
}
