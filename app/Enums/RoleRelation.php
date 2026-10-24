<?php

declare(strict_types=1);

namespace App\Enums;

enum RoleRelation: string
{
    case PERMISSIONS = 'permissions';
    case USERS = 'users';

    public function label(): string
    {
        return $this->value;
    }
}
