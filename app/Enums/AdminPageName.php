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
    case SETTINGS = 'admin.settings';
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
            self::SETTINGS => LangKey::ADMIN_PAGE_SETTINGS->value,
            self::LOGIN => LangKey::ADMIN_PAGE_LOGIN->value,
        };
    }

    public function icon(): AdminIcon
    {
        return match ($this) {
            self::DASHBOARD => AdminIcon::DASHBOARD,
            self::EXTENSIONS => AdminIcon::EXTENSIONS,
            self::THEMES => AdminIcon::THEMES,
            self::USERS => AdminIcon::USERS,
            self::ROLES => AdminIcon::ROLES,
            self::AUDIT_LOGS => AdminIcon::AUDIT_LOGS,
            self::SETTINGS => AdminIcon::ACTION_SETTINGS,
            self::LOGIN => AdminIcon::LOGIN,
        };
    }
}
