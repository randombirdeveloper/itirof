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
    case ADMIN_USER_CREATE = 'admin.users.create';
    case ADMIN_USER_STORE = 'admin.users.store';
    case ADMIN_USER_EDIT = 'admin.users.edit';
    case ADMIN_USER_UPDATE = 'admin.users.update';
    case ADMIN_USER_DELETE = 'admin.users.delete';
    case ADMIN_ROLES = 'admin.roles';
    case ADMIN_ROLE_PERMISSIONS = 'admin.roles.permissions';
    case ADMIN_ROLE_CREATE = 'admin.roles.create';
    case ADMIN_ROLE_STORE = 'admin.roles.store';
    case ADMIN_ROLE_EDIT = 'admin.roles.edit';
    case ADMIN_ROLE_UPDATE = 'admin.roles.update';
    case ADMIN_ROLE_DELETE = 'admin.roles.delete';
    case ADMIN_AUDIT_LOGS = 'admin.audit_logs';
    case ADMIN_SETTINGS = 'admin.settings';
    case ADMIN_SETTINGS_UPDATE = 'admin.settings.update';
    case ADMIN_LOGIN = 'admin.login';
    case ADMIN_LOGIN_ACTION = 'admin.login.action';
    case ADMIN_LOGOUT = 'admin.logout';
    case ADMIN_SESSION_PING = 'admin.session.ping';
    case ADMIN_FORGOT_PASSWORD = 'admin.forgot_password';
    case ADMIN_FORGOT_PASSWORD_ACTION = 'admin.forgot_password.action';
    case ADMIN_RESET_PASSWORD = 'admin.reset_password';
    case ADMIN_RESET_PASSWORD_ACTION = 'admin.reset_password.action';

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
            self::ADMIN_USER_CREATE => LangKey::ROUTE_ADMIN_USER_CREATE,
            self::ADMIN_USER_STORE => LangKey::ROUTE_ADMIN_USER_STORE,
            self::ADMIN_USER_EDIT => LangKey::ROUTE_ADMIN_USER_EDIT,
            self::ADMIN_USER_UPDATE => LangKey::ROUTE_ADMIN_USER_UPDATE,
            self::ADMIN_USER_DELETE => LangKey::ROUTE_ADMIN_USER_DELETE,
            self::ADMIN_ROLES => LangKey::ROUTE_ADMIN_ROLES,
            self::ADMIN_ROLE_PERMISSIONS => LangKey::ROUTE_ADMIN_ROLE_PERMISSIONS,
            self::ADMIN_ROLE_CREATE => LangKey::ROUTE_ADMIN_ROLE_CREATE,
            self::ADMIN_ROLE_STORE => LangKey::ROUTE_ADMIN_ROLE_STORE,
            self::ADMIN_ROLE_EDIT => LangKey::ROUTE_ADMIN_ROLE_EDIT,
            self::ADMIN_ROLE_UPDATE => LangKey::ROUTE_ADMIN_ROLE_UPDATE,
            self::ADMIN_ROLE_DELETE => LangKey::ROUTE_ADMIN_ROLE_DELETE,
            self::ADMIN_AUDIT_LOGS => LangKey::ROUTE_ADMIN_AUDIT_LOGS,
            self::ADMIN_SETTINGS => LangKey::ROUTE_ADMIN_SETTINGS,
            self::ADMIN_SETTINGS_UPDATE => LangKey::ROUTE_ADMIN_SETTINGS_UPDATE,
            self::ADMIN_LOGIN => LangKey::ROUTE_ADMIN_LOGIN,
            self::ADMIN_LOGIN_ACTION => LangKey::ROUTE_ADMIN_LOGIN_ACTION,
            self::ADMIN_LOGOUT => LangKey::ROUTE_ADMIN_LOGOUT,
            self::ADMIN_SESSION_PING => LangKey::ROUTE_ADMIN_SESSION_PING,
            self::ADMIN_FORGOT_PASSWORD => LangKey::ROUTE_ADMIN_FORGOT_PASSWORD,
            self::ADMIN_FORGOT_PASSWORD_ACTION => LangKey::ROUTE_ADMIN_FORGOT_PASSWORD_ACTION,
            self::ADMIN_RESET_PASSWORD => LangKey::ROUTE_ADMIN_RESET_PASSWORD,
            self::ADMIN_RESET_PASSWORD_ACTION => LangKey::ROUTE_ADMIN_RESET_PASSWORD_ACTION,
        };
    }

    public function label(): string
    {
        return $this->slugKey()->value;
    }
}
