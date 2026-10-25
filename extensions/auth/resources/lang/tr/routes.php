<?php

declare(strict_types=1);

return [
    'ext.auth.route.login' => 'giris',
    'ext.auth.route.register' => 'kayit',
    'ext.auth.route.forgot' => 'sifremi-unuttum',
    'ext.auth.route.action_login' => 'giris/onay',
    'ext.auth.route.action_register' => 'kayit/olustur',
    'ext.auth.route.action_logout' => 'cikis',
    'ext.auth.route.action_password_reset_link' => 'sifre-sifirla/talep',
    'ext.auth.route.action_password_reset_confirm' => 'sifre-sifirla/onay',
    'ext.auth.route.action_verify_email' => 'eposta-dogrula',
    'ext.auth.route.admin_index' => 'uyelik-giris',
    'ext.auth.route.admin_settings' => 'uyelik-giris/ayarlar',
];
