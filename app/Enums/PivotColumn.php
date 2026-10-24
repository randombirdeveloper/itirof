<?php

declare(strict_types=1);

namespace App\Enums;

enum PivotColumn: string
{
    case ID = 'id';
    case USER_ID = 'user_id';
    case ROLE_ID = 'role_id';
    case PERMISSION_ID = 'permission_id';

    public function label(): string
    {
        return $this->value;
    }
}
