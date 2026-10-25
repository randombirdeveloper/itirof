<?php

declare(strict_types=1);

namespace Extensions\Ship\Enums;

enum ShipPermission: string
{
    case VIEW = 'ship.view';
    case MODERATE = 'ship.moderate';
    case SETTINGS = 'ship.settings';

    public function label(): string
    {
        return $this->value;
    }
}
