<?php

declare(strict_types=1);

namespace Extensions\Franchise\Enums;

enum FranchiseTable: string
{
    case SITES = 'fr_sites';
    case APPLICATIONS = 'fr_applications';
    case TOKENS = 'fr_tokens';
    case SETTINGS = 'fr_settings';

    public function label(): string
    {
        return $this->value;
    }
}
