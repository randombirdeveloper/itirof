<?php

declare(strict_types=1);

namespace Extensions\Media\Enums;

enum MediaLang: string
{
    case ADMIN_NAV_LABEL = 'ext.media.admin.nav_label';
    case ADMIN_TITLE = 'ext.media.admin.title';
    case ADMIN_SUBTITLE = 'ext.media.admin.subtitle';
    case ROUTE_ADMIN_INDEX = 'ext.media.route.admin_index';
    case ROUTE_ADMIN_UPLOAD = 'ext.media.route.admin_upload';
    case ROUTE_ADMIN_UPDATE = 'ext.media.route.admin_update';
    case ROUTE_ADMIN_DELETE = 'ext.media.route.admin_delete';
    case ROUTE_ADMIN_SETTINGS = 'ext.media.route.admin_settings';
    case UPLOAD_CARD = 'ext.media.admin.upload_card';
    case FILE_LABEL = 'ext.media.admin.file_label';
    case ALT_TEXT_EN = 'ext.media.admin.alt_text_en';
    case ALT_TEXT_TR = 'ext.media.admin.alt_text_tr';
    case CAPTION_EN = 'ext.media.admin.caption_en';
    case CAPTION_TR = 'ext.media.admin.caption_tr';
    case UPLOAD_BTN = 'ext.media.admin.upload_btn';
    case SETTINGS_CARD = 'ext.media.admin.settings_card';
    case MAX_SIZE_KB = 'ext.media.admin.max_size_kb';
    case STRIP_EXIF = 'ext.media.admin.strip_exif';
    case GENERATE_VARIANTS = 'ext.media.admin.generate_variants';
    case SAVE_SETTINGS = 'ext.media.admin.save_settings';
    case ITEMS_CARD = 'ext.media.admin.items_card';
    case COL_ID = 'ext.media.admin.col_id';
    case COL_FILENAME = 'ext.media.admin.col_filename';
    case COL_MIME = 'ext.media.admin.col_mime';
    case COL_SIZE = 'ext.media.admin.col_size';
    case COL_DIMENSIONS = 'ext.media.admin.col_dimensions';
    case COL_ACTIONS = 'ext.media.admin.col_actions';
    case DELETE_BTN = 'ext.media.admin.delete_btn';
    case UPDATE_BTN = 'ext.media.admin.update_btn';
    case YES = 'ext.media.admin.yes';
    case NO = 'ext.media.admin.no';
    case FLASH_UPLOADED = 'ext.media.flash.uploaded';
    case FLASH_UPDATED = 'ext.media.flash.updated';
    case FLASH_DELETED = 'ext.media.flash.deleted';
    case FLASH_SETTINGS_SAVED = 'ext.media.flash.settings_saved';
    case ERROR_NOT_FOUND = 'ext.media.errors.not_found';

    public function label(): string
    {
        return $this->value;
    }
}
