<?php

declare(strict_types=1);

namespace Extensions\Franchise\Enums;

enum FranchiseNetworkMode: string
{
    case GENERAL_HUB = 'general_hub';
    case DIRECTORY_ONLY = 'directory_only';

    public function label(): string
    {
        return match ($this) {
            self::GENERAL_HUB => FranchiseLang::MODE_GENERAL_HUB->value,
            self::DIRECTORY_ONLY => FranchiseLang::MODE_DIRECTORY_ONLY->value,
        };
    }
}
