<?php

declare(strict_types=1);

namespace Extensions\Ship\Enums;

enum ShipHook: string
{
    case CARD_ACTIONS = 'ship.card.actions';
    case REPORT_TARGET_RESOLVE = 'report.target.resolve';
    case REPORT_TARGET_MODERATE = 'report.target.moderate';

    public function label(): string
    {
        return $this->value;
    }
}
