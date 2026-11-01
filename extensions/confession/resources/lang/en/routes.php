<?php

declare(strict_types=1);

return [
    'ext.confession.route.home' => 'confessions',
    'ext.confession.route.submit' => 'write-confession',
    'ext.confession.route.detail' => 'confession/{slug}',
    'ext.confession.route.appeal' => 'appeal-removal',
    'ext.confession.route.kvkk' => 'privacy-kvkk',
    'ext.confession.route.bookmarks' => 'bookmarks',
    'ext.confession.route.action_store' => 'confessions/submit',
    'ext.confession.route.action_comment' => 'confessions/{id}/comments',
    'ext.confession.route.action_react' => 'confessions/reactions/toggle',
    'ext.confession.route.action_appeal' => 'appeal-removal/submit',
    'ext.confession.route.action_appeal_status' => 'appeal-removal/status',
    'ext.confession.route.admin_index' => 'confessions',
    'ext.confession.route.admin_confession_status' => 'confessions/status',
    'ext.confession.route.admin_confession_delete' => 'confessions/delete',
    'ext.confession.route.admin_comment_status' => 'confessions/comments/status',
    'ext.confession.route.admin_comment_delete' => 'confessions/comments/delete',
    'ext.confession.route.admin_appeal_status' => 'confessions/appeals/status',
    'ext.confession.route.admin_appeal_delete' => 'confessions/appeals/delete',
    'ext.confession.route.admin_settings_update' => 'confessions/settings',
    'ext.confession.route.admin_bulk_moderate' => 'confessions/bulk-moderate',
];
