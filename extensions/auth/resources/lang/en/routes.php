<?php

declare(strict_types=1);

return [
    'ext.auth.route.login' => 'auth/login',
    'ext.auth.route.register' => 'auth/register',
    'ext.auth.route.forgot' => 'auth/forgot-password',
    'ext.auth.route.action_login' => 'auth/login/submit',
    'ext.auth.route.action_register' => 'auth/register/submit',
    'ext.auth.route.action_logout' => 'auth/logout',
    'ext.auth.route.action_password_reset_link' => 'auth/password-reset/request',
    'ext.auth.route.action_password_reset_confirm' => 'auth/password-reset/confirm',
    'ext.auth.route.action_verify_email' => 'auth/verify-email',
    'ext.auth.route.admin_index' => 'auth-portal',
    'ext.auth.route.admin_settings' => 'auth-portal/settings',
];
