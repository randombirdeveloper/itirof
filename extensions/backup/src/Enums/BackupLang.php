<?php

declare(strict_types=1);

namespace Extensions\Backup\Enums;

enum BackupLang: string
{
    case ADMIN_NAV = 'ext.backup.admin_nav';
    case ADMIN_TITLE = 'ext.backup.admin_title';
    case ADMIN_SUBTITLE = 'ext.backup.admin_subtitle';
    case WIDGET_ARCHIVES = 'ext.backup.widget_archives';
    case ROUTE_ADMIN_INDEX = 'ext.backup.route.admin_index';
    case ROUTE_ADMIN_CREATE = 'ext.backup.route.admin_create';
    case ROUTE_ADMIN_DELETE = 'ext.backup.route.admin_delete';
    case ROUTE_ADMIN_SETTINGS = 'ext.backup.route.admin_settings';
    case CREATE_TITLE = 'ext.backup.create_title';
    case LABEL_INPUT = 'ext.backup.label_input';
    case CREATE_SUBMIT = 'ext.backup.create_submit';
    case SETTINGS_TITLE = 'ext.backup.settings_title';
    case RETENTION_LABEL = 'ext.backup.retention_label';
    case CRON_LABEL = 'ext.backup.cron_label';
    case AUTO_PRUNE_LABEL = 'ext.backup.auto_prune_label';
    case OPTION_YES = 'ext.backup.option_yes';
    case OPTION_NO = 'ext.backup.option_no';
    case SAVE_SETTINGS = 'ext.backup.save_settings';
    case ARCHIVES_TITLE = 'ext.backup.archives_title';
    case COL_FILENAME = 'ext.backup.col_filename';
    case COL_LABEL = 'ext.backup.col_label';
    case COL_SIZE = 'ext.backup.col_size';
    case COL_CHECKSUM = 'ext.backup.col_checksum';
    case COL_ACTIONS = 'ext.backup.col_actions';
    case DELETE_BTN = 'ext.backup.delete_btn';
    case FLASH_CREATED = 'ext.backup.flash_created';
    case FLASH_DELETED = 'ext.backup.flash_deleted';
    case FLASH_SETTINGS_SAVED = 'ext.backup.flash_settings_saved';

    public function label(): string
    {
        return $this->value;
    }
}
