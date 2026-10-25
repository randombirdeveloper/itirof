<?php

declare(strict_types=1);

namespace Extensions\Auth\Enums;

enum AuthLang: string
{
    case UI_TITLE = 'ext.auth.ui.title';
    case UI_COMPONENT_AUTH_CARD = 'ext.auth.ui.component_auth_card';
    case ROUTE_LOGIN = 'ext.auth.route.login';
    case ROUTE_REGISTER = 'ext.auth.route.register';
    case ROUTE_FORGOT = 'ext.auth.route.forgot';
    case ROUTE_ACTION_LOGIN = 'ext.auth.route.action_login';
    case ROUTE_ACTION_REGISTER = 'ext.auth.route.action_register';
    case ROUTE_ACTION_LOGOUT = 'ext.auth.route.action_logout';
    case ROUTE_ACTION_PASSWORD_RESET_LINK = 'ext.auth.route.action_password_reset_link';
    case ROUTE_ACTION_PASSWORD_RESET_CONFIRM = 'ext.auth.route.action_password_reset_confirm';
    case ROUTE_ACTION_VERIFY_EMAIL = 'ext.auth.route.action_verify_email';
    case ROUTE_ADMIN_INDEX = 'ext.auth.route.admin_index';
    case ROUTE_ADMIN_SETTINGS = 'ext.auth.route.admin_settings';
    case PAGE_LOGIN_TITLE = 'ext.auth.page.login_title';
    case PAGE_REGISTER_TITLE = 'ext.auth.page.register_title';
    case PAGE_FORGOT_TITLE = 'ext.auth.page.forgot_title';
    case MSG_REGISTERED = 'ext.auth.msg.registered';
    case MSG_LOGGED_IN = 'ext.auth.msg.logged_in';
    case MSG_LOGGED_OUT = 'ext.auth.msg.logged_out';
    case MSG_RESET_LINK_ISSUED = 'ext.auth.msg.reset_link_issued';
    case MSG_PASSWORD_RESET_DONE = 'ext.auth.msg.password_reset_done';
    case MSG_EMAIL_VERIFIED = 'ext.auth.msg.email_verified';
    case MSG_SETTINGS_SAVED = 'ext.auth.msg.settings_saved';
    case MSG_REGISTRATION_CLOSED = 'ext.auth.msg.registration_closed';
    case MSG_LOGIN_CLOSED = 'ext.auth.msg.login_closed';
    case MSG_RESET_CLOSED = 'ext.auth.msg.reset_closed';
    case ADMIN_NAV_LABEL = 'ext.auth.admin.nav_label';
    case ADMIN_TITLE = 'ext.auth.admin.title';
    case ADMIN_SUBTITLE = 'ext.auth.admin.subtitle';
    case ADMIN_ALLOW_REGISTRATION = 'ext.auth.admin.allow_registration';
    case ADMIN_ALLOW_REGISTRATION_DESC = 'ext.auth.admin.allow_registration_desc';
    case ADMIN_ALLOW_LOGIN = 'ext.auth.admin.allow_login';
    case ADMIN_ALLOW_LOGIN_DESC = 'ext.auth.admin.allow_login_desc';
    case ADMIN_ALLOW_RESET = 'ext.auth.admin.allow_reset';
    case ADMIN_ALLOW_RESET_DESC = 'ext.auth.admin.allow_reset_desc';
    case ADMIN_SAVE_BTN = 'ext.auth.admin.save_btn';

    public function label(): string
    {
        return $this->value;
    }
}
