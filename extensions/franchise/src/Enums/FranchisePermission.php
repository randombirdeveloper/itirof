<?php

declare(strict_types=1);

namespace Extensions\Franchise\Enums;

enum FranchisePermission: string
{
    case VIEW = 'franchise.view';
    case MANAGE = 'franchise.manage';
    case SETTINGS = 'franchise.settings';

    public function label(): string
    {
        return $this->value;
    }
}
