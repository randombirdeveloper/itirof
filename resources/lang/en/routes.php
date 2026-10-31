<?php

declare(strict_types=1);

return [
    'routes.home' => 'home',
    'routes.admin' => 'admin',
    'routes.admin.dashboard' => 'dashboard',
    'routes.admin.extensions' => 'extensions',
    'routes.admin.extensions.action' => 'extensions/action',
    'routes.admin.themes' => 'themes',
    'routes.admin.themes.activate' => 'themes/activate',
    'routes.admin.themes.settings' => 'themes/settings',
    'routes.admin.users' => 'users',
    'routes.admin.users.status' => 'users/status',
    'routes.admin.roles' => 'roles',
    'routes.admin.roles.permissions' => 'roles/permissions',
    'routes.admin.audit_logs' => 'audit-logs',
    'routes.admin.login' => 'sign-in',
    'routes.admin.login.action' => 'sign-in/submit',
    'routes.admin.logout' => 'sign-out',
    'routes.about' => 'about',
    'routes.health' => 'health',
    'routes.install' => 'install',
    'routes.install.run' => 'install/run',
    'routes.user.profile' => 'users/{id}',
    'routes.auth.login' => 'login',
    'routes.auth.register' => 'register',
    'routes.auth.logout' => 'logout',
];
