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
    case ADMIN_FORGOT_PASSWORD = 'admin/forgot_password.twig';
    case ADMIN_RESET_PASSWORD = 'admin/reset_password.twig';
    case ADMIN_DASHBOARD = 'admin/dashboard.twig';
    case ADMIN_EXTENSIONS = 'admin/extensions.twig';
    case ADMIN_THEMES = 'admin/themes.twig';
    case ADMIN_USERS = 'admin/users.twig';
    case ADMIN_USER_FORM = 'admin/user_form.twig';
    case ADMIN_ROLES = 'admin/roles.twig';
    case ADMIN_ROLE_FORM = 'admin/role_form.twig';
    case ADMIN_AUDIT_LOGS = 'admin/audit_logs.twig';
    case ADMIN_SETTINGS = 'admin/settings.twig';
    case ERROR_PAGE = 'errors/error.twig';
    case ERROR_STATE = 'components/error-state.twig';
    case MEDIA_PICTURE = 'components/media/picture.twig';
    case INSTALL = 'install/index.twig';
    case INSTALL_WIZARD = 'components/install/wizard-card.twig';
    case INSTALL_STEP_ENV = 'components/install/step-environment.twig';
    case INSTALL_STEP_APPEARANCE = 'components/install/step-appearance.twig';
    case INSTALL_STEP_ADMIN = 'components/install/step-admin.twig';
    case INSTALL_STEP_EXTENSIONS = 'components/install/step-extensions.twig';
    case INSTALL_STEP_PROVISION = 'components/install/step-provision.twig';

    public function label(): string
    {
        return $this->value;
    }
}
