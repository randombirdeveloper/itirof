<?php

declare(strict_types=1);

namespace App\Enums;

enum PermissionKey: string
{
    case USER_VIEW = 'user.view';
    case USER_UPDATE = 'user.update';
    case USER_DELETE = 'user.delete';
    case ROLE_ASSIGN = 'role.assign';
    case EXTENSION_MANAGE = 'extension.manage';
    case SYSTEM_MANAGE = 'system.manage';

    public function label(): string
    {
        return $this->value;
    }
}
