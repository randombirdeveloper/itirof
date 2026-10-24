<?php

declare(strict_types=1);

namespace App\Enums;

enum TableName: string
{
    case USERS = 'users';
    case ROLES = 'roles';
    case PERMISSIONS = 'permissions';
    case ROLE_PERMISSIONS = 'role_permissions';
    case USER_ROLES = 'user_roles';
    case PASSWORD_RESETS = 'password_resets';
    case AUDIT_LOGS = 'audit_logs';
    case EXTENSIONS = 'extensions';
    case MIGRATIONS = 'migrations';

    public function label(): string
    {
        return $this->value;
    }
}
