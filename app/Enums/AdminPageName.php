<?php

declare(strict_types=1);

namespace App\Enums;

enum AdminPageName: string
{
    case DASHBOARD = 'admin.dashboard';
    case EXTENSIONS = 'admin.extensions';
    case THEMES = 'admin.themes';
    case USERS = 'admin.users';
    case ROLES = 'admin.roles';
    case AUDIT_LOGS = 'admin.audit_logs';
    case LOGIN = 'admin.login';

    public function label(): string
    {
        return match ($this) {
            self::DASHBOARD => LangKey::ADMIN_PAGE_DASHBOARD->value,
            self::EXTENSIONS => LangKey::ADMIN_PAGE_EXTENSIONS->value,
            self::THEMES => LangKey::ADMIN_PAGE_THEMES->value,
            self::USERS => LangKey::ADMIN_PAGE_USERS->value,
            self::ROLES => LangKey::ADMIN_PAGE_ROLES->value,
            self::AUDIT_LOGS => LangKey::ADMIN_PAGE_AUDIT_LOGS->value,
            self::LOGIN => LangKey::ADMIN_PAGE_LOGIN->value,
        };
    }
}
