<?php

declare(strict_types=1);

namespace App\Enums;

enum RouteName: string
{
    case HOME = 'home';
    case ABOUT = 'about';
    case HEALTH = 'health';
    case INSTALL = 'install';
    case INSTALL_RUN = 'install.run';
    case USER_PROFILE = 'user.profile';
    case AUTH_LOGIN = 'auth.login';
    case AUTH_REGISTER = 'auth.register';
    case AUTH_LOGOUT = 'auth.logout';
    case ADMIN = 'admin';
    case ADMIN_DASHBOARD = 'admin.dashboard';
    case ADMIN_EXTENSIONS = 'admin.extensions';
    case ADMIN_EXTENSION_ACTION = 'admin.extensions.action';
    case ADMIN_THEMES = 'admin.themes';
    case ADMIN_THEME_ACTIVATE = 'admin.themes.activate';
    case ADMIN_THEME_SETTINGS = 'admin.themes.settings';
    case ADMIN_USERS = 'admin.users';
    case ADMIN_USER_STATUS = 'admin.users.status';
    case ADMIN_ROLES = 'admin.roles';
    case ADMIN_ROLE_PERMISSIONS = 'admin.roles.permissions';
    case ADMIN_AUDIT_LOGS = 'admin.audit_logs';
    case ADMIN_LOGIN = 'admin.login';
    case ADMIN_LOGIN_ACTION = 'admin.login.action';
    case ADMIN_LOGOUT = 'admin.logout';

    public function slugKey(): LangKey
    {
        return match ($this) {
            self::HOME => LangKey::ROUTE_HOME,
            self::ABOUT => LangKey::ROUTE_ABOUT,
            self::HEALTH => LangKey::ROUTE_HEALTH,
            self::INSTALL => LangKey::ROUTE_INSTALL,
            self::INSTALL_RUN => LangKey::ROUTE_INSTALL_RUN,
            self::USER_PROFILE => LangKey::ROUTE_USER_PROFILE,
            self::AUTH_LOGIN => LangKey::ROUTE_AUTH_LOGIN,
            self::AUTH_REGISTER => LangKey::ROUTE_AUTH_REGISTER,
            self::AUTH_LOGOUT => LangKey::ROUTE_AUTH_LOGOUT,
            self::ADMIN => LangKey::ROUTE_ADMIN,
            self::ADMIN_DASHBOARD => LangKey::ROUTE_ADMIN_DASHBOARD,
            self::ADMIN_EXTENSIONS => LangKey::ROUTE_ADMIN_EXTENSIONS,
            self::ADMIN_EXTENSION_ACTION => LangKey::ROUTE_ADMIN_EXTENSION_ACTION,
            self::ADMIN_THEMES => LangKey::ROUTE_ADMIN_THEMES,
            self::ADMIN_THEME_ACTIVATE => LangKey::ROUTE_ADMIN_THEME_ACTIVATE,
            self::ADMIN_THEME_SETTINGS => LangKey::ROUTE_ADMIN_THEME_SETTINGS,
            self::ADMIN_USERS => LangKey::ROUTE_ADMIN_USERS,
            self::ADMIN_USER_STATUS => LangKey::ROUTE_ADMIN_USER_STATUS,
            self::ADMIN_ROLES => LangKey::ROUTE_ADMIN_ROLES,
            self::ADMIN_ROLE_PERMISSIONS => LangKey::ROUTE_ADMIN_ROLE_PERMISSIONS,
            self::ADMIN_AUDIT_LOGS => LangKey::ROUTE_ADMIN_AUDIT_LOGS,
            self::ADMIN_LOGIN => LangKey::ROUTE_ADMIN_LOGIN,
            self::ADMIN_LOGIN_ACTION => LangKey::ROUTE_ADMIN_LOGIN_ACTION,
            self::ADMIN_LOGOUT => LangKey::ROUTE_ADMIN_LOGOUT,
        };
    }

    public function label(): string
    {
        return $this->slugKey()->value;
    }
}
