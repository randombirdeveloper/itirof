<?php

declare(strict_types=1);

namespace Extensions\Ship\Enums;

enum ShipStatus: string
{
    case APPROVED = 'approved';
    case PENDING = 'pending';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::APPROVED => 'ext.ship.status.approved',
            self::PENDING => 'ext.ship.status.pending',
            self::REJECTED => 'ext.ship.status.rejected',
        };
    }
}
