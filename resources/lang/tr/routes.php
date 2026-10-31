<?php

declare(strict_types=1);

return [
    'routes.home' => 'anasayfa',
    'routes.admin' => 'yonetim',
    'routes.admin.dashboard' => 'panel',
    'routes.admin.extensions' => 'eklentiler',
    'routes.admin.extensions.action' => 'eklentiler/islem',
    'routes.admin.themes' => 'temalar',
    'routes.admin.themes.activate' => 'temalar/etkinlestir',
    'routes.admin.themes.settings' => 'temalar/ayarlar',
    'routes.admin.users' => 'kullanicilar',
    'routes.admin.users.status' => 'kullanicilar/durum',
    'routes.admin.roles' => 'roller',
    'routes.admin.roles.permissions' => 'roller/yetkiler',
    'routes.admin.audit_logs' => 'denetim-kayitlari',
    'routes.admin.login' => 'oturum-ac',
    'routes.admin.login.action' => 'oturum-ac/onay',
    'routes.admin.logout' => 'oturum-kapat',
    'routes.about' => 'hakkimizda',
    'routes.health' => 'saglik',
    'routes.install' => 'kurulum',
    'routes.install.run' => 'kurulum/calistir',
    'routes.user.profile' => 'kullanicilar/{id}',
    'routes.auth.login' => 'giris',
    'routes.auth.register' => 'kayit',
    'routes.auth.logout' => 'cikis',
];
