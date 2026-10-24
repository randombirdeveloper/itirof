<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRelation: string
{
    case ROLES = 'roles';
    case AUDIT_LOGS = 'auditLogs';
    case PASSWORD_RESET = 'passwordReset';

    public function label(): string
    {
        return $this->value;
    }
}
