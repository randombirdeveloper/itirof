<?php

declare(strict_types=1);

namespace Extensions\Franchise\Enums;

enum FranchiseSiteStatus: string
{
    case PROVISIONING = 'provisioning';
    case ACTIVE = 'active';
    case SUSPENDED = 'suspended';
    case CLOSED = 'closed';
    case FAILED = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::PROVISIONING => FranchiseLang::STATUS_PROVISIONING->value,
            self::ACTIVE => FranchiseLang::STATUS_ACTIVE->value,
            self::SUSPENDED => FranchiseLang::STATUS_SUSPENDED->value,
            self::CLOSED => FranchiseLang::STATUS_CLOSED->value,
            self::FAILED => FranchiseLang::STATUS_FAILED->value,
        };
    }
}
