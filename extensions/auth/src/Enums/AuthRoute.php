<?php

declare(strict_types=1);

namespace Extensions\Auth\Enums;

enum AuthRoute: string
{
    case LOGIN_PAGE = 'ext.auth.login';
    case REGISTER_PAGE = 'ext.auth.register';
    case FORGOT_PAGE = 'ext.auth.forgot';
    case ACTION_LOGIN = 'ext.auth.action.login';
    case ACTION_REGISTER = 'ext.auth.action.register';
    case ACTION_LOGOUT = 'ext.auth.action.logout';
    case ACTION_PASSWORD_RESET_LINK = 'ext.auth.action.password_reset_link';
    case ACTION_PASSWORD_RESET_CONFIRM = 'ext.auth.action.password_reset_confirm';
    case ACTION_VERIFY_EMAIL = 'ext.auth.action.verify_email';
    case ADMIN_INDEX = 'ext.auth.admin.index';
    case ADMIN_SETTINGS = 'ext.auth.admin.settings';

    public function label(): string
    {
        return $this->value;
    }

    public function icon(): string
    {
        return 'fa-solid fa-user-lock';
    }
}
