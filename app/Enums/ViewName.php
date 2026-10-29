<?php

declare(strict_types=1);

namespace App\Enums;

enum ViewName: string
{
    case LAYOUT = 'layout.twig';
    case HOME = 'home.twig';
    case USER_SHOW = 'user/show.twig';
    case FORM_INPUT = 'components/form/input.twig';
    case FORM_TEXTAREA = 'components/form/textarea.twig';
    case FORM_SELECT = 'components/form/select.twig';
    case FORM_CHECKBOX = 'components/form/checkbox.twig';
    case FORM_BUTTON = 'components/form/button.twig';
    case ADMIN_SHELL = 'components/admin/shell.twig';
    case ADMIN_AUTH_SHELL = 'components/admin/auth-shell.twig';
    case ADMIN_LOGIN_CARD = 'components/admin/login-card.twig';
    case ADMIN_SIDEBAR = 'components/admin/sidebar.twig';
    case ADMIN_LOGIN = 'admin/login.twig';
    case ADMIN_DASHBOARD = 'admin/dashboard.twig';
    case ADMIN_EXTENSIONS = 'admin/extensions.twig';
    case ADMIN_THEMES = 'admin/themes.twig';
    case ADMIN_USERS = 'admin/users.twig';
    case ADMIN_ROLES = 'admin/roles.twig';
    case ADMIN_AUDIT_LOGS = 'admin/audit_logs.twig';
    case ERROR_PAGE = 'errors/error.twig';
    case ERROR_STATE = 'components/error-state.twig';
    case MEDIA_PICTURE = 'components/media/picture.twig';

    public function label(): string
    {
        return $this->value;
    }
}
