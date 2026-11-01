<?php

declare(strict_types=1);

namespace Extensions\Notification\Enums;

enum NotificationLang: string
{
    case ADMIN_NAV_LABEL = 'ext.notification.admin.nav_label';
    case ADMIN_TITLE = 'ext.notification.admin.title';
    case ADMIN_SUBTITLE = 'ext.notification.admin.subtitle';
    case ROUTE_FEED = 'ext.notification.route.feed';
    case ROUTE_READ = 'ext.notification.route.read';
    case ROUTE_READ_ALL = 'ext.notification.route.read_all';
    case ROUTE_PREFERENCES = 'ext.notification.route.preferences';
    case ROUTE_ADMIN_INDEX = 'ext.notification.route.admin_index';
    case ROUTE_ADMIN_BROADCAST = 'ext.notification.route.admin_broadcast';
    case ROUTE_ADMIN_SETTINGS = 'ext.notification.route.admin_settings';
    case ROUTE_ADMIN_DELETE = 'ext.notification.route.admin_delete';
    case BROADCAST_CARD = 'ext.notification.admin.broadcast_card';
    case TITLE_LABEL = 'ext.notification.admin.title_label';
    case BODY_LABEL = 'ext.notification.admin.body_label';
    case TARGET_URL_LABEL = 'ext.notification.admin.target_url_label';
    case RECIPIENT_ID_LABEL = 'ext.notification.admin.recipient_id_label';
    case SEND_BTN = 'ext.notification.admin.send_btn';
    case SETTINGS_CARD = 'ext.notification.admin.settings_card';
    case ENABLED_LABEL = 'ext.notification.admin.enabled_label';
    case POLL_INTERVAL_LABEL = 'ext.notification.admin.poll_interval_label';
    case SAVE_SETTINGS_BTN = 'ext.notification.admin.save_settings_btn';
    case RECENT_CARD = 'ext.notification.admin.recent_card';
    case COL_ID = 'ext.notification.admin.col_id';
    case COL_USER = 'ext.notification.admin.col_user';
    case COL_TYPE = 'ext.notification.admin.col_type';
    case COL_TITLE = 'ext.notification.admin.col_title';
    case COL_STATUS = 'ext.notification.admin.col_status';
    case STATUS_READ = 'ext.notification.admin.status_read';
    case STATUS_UNREAD = 'ext.notification.admin.status_unread';
    case DELETE_BTN = 'ext.notification.admin.delete_btn';
    case YES = 'ext.notification.admin.yes';
    case NO = 'ext.notification.admin.no';
    case BELL_TITLE = 'ext.notification.ui.bell_title';
    case MARK_ALL_READ = 'ext.notification.ui.mark_all_read';
    case EMPTY_TEXT = 'ext.notification.ui.empty_text';
    case FLASH_BROADCAST_SENT = 'ext.notification.flash.broadcast_sent';
    case FLASH_SETTINGS_SAVED = 'ext.notification.flash.settings_saved';
    case FLASH_UPDATED = 'ext.notification.flash.updated';
    case FLASH_DELETED = 'ext.notification.flash.deleted';

    public function label(): string
    {
        return $this->value;
    }
}
