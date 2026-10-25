<?php

declare(strict_types=1);

namespace App\Enums;

enum SecurityEvent: string
{
    case LOGIN_SUCCESS = 'auth.login.success';
    case LOGIN_FAILED = 'auth.login.failed';
    case LOGOUT = 'auth.logout';
    case PASSWORD_RESET_REQUESTED = 'auth.password_reset.requested';
    case PASSWORD_RESET_COMPLETED = 'auth.password_reset.completed';
    case EMAIL_VERIFIED = 'auth.email.verified';
    case ROLE_ASSIGNED = 'rbac.role.assigned';
    case PERMISSION_DENIED = 'rbac.permission.denied';
    case EXTENSION_CHANGED = 'extension.lifecycle.changed';
    case EXTENSION_ACTION = 'security.extension.action';
    case USER_STATUS_CHANGED = 'user.status_changed';

    public function label(): string
    {
        return $this->value;
    }
}
