<?php

declare(strict_types=1);

namespace Extensions\Franchise\Enums;

enum FranchiseApplicationStatus: string
{
    case PENDING = 'pending';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => FranchiseLang::APP_STATUS_PENDING->value,
            self::APPROVED => FranchiseLang::APP_STATUS_APPROVED->value,
            self::REJECTED => FranchiseLang::APP_STATUS_REJECTED->value,
        };
    }
}
