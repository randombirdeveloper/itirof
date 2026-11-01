<?php

declare(strict_types=1);

return [
    'ext.confession.route.home' => 'itiraflar',
    'ext.confession.route.submit' => 'itiraf-et',
    'ext.confession.route.detail' => 'itiraf/{slug}',
    'ext.confession.route.appeal' => 'itiraz-kaldirma',
    'ext.confession.route.kvkk' => 'kvkk-aydinlatma',
    'ext.confession.route.bookmarks' => 'kaydedilenler',
    'ext.confession.route.action_store' => 'itiraflar/gonder',
    'ext.confession.route.action_comment' => 'itiraflar/{id}/yorumlar',
    'ext.confession.route.action_react' => 'itiraflar/reaksiyon/degistir',
    'ext.confession.route.action_appeal' => 'itiraz-kaldirma/gonder',
    'ext.confession.route.action_appeal_status' => 'itiraz-kaldirma/durum',
    'ext.confession.route.admin_index' => 'itiraflar',
    'ext.confession.route.admin_confession_status' => 'itiraflar/durum',
    'ext.confession.route.admin_confession_delete' => 'itiraflar/sil',
    'ext.confession.route.admin_comment_status' => 'itiraflar/yorumlar/durum',
    'ext.confession.route.admin_comment_delete' => 'itiraflar/yorumlar/sil',
    'ext.confession.route.admin_appeal_status' => 'itiraflar/itirazlar/durum',
    'ext.confession.route.admin_appeal_delete' => 'itiraflar/itirazlar/sil',
    'ext.confession.route.admin_settings_update' => 'itiraflar/ayarlar',
    'ext.confession.route.admin_bulk_moderate' => 'itiraflar/toplu-moderasyon',
];
