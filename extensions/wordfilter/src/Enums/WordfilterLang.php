<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\Enums;

enum WordfilterLang: string
{
    case ADMIN_NAV_LABEL = 'ext.wordfilter.admin.nav_label';
    case ADMIN_TITLE = 'ext.wordfilter.admin.title';
    case ADMIN_SUBTITLE = 'ext.wordfilter.admin.subtitle';
    case ADMIN_CREATE_TITLE = 'ext.wordfilter.admin.create_title';
    case ADMIN_TERMS_LABEL = 'ext.wordfilter.admin.terms_label';
    case ADMIN_TERMS_PLACEHOLDER = 'ext.wordfilter.admin.terms_placeholder';
    case ADMIN_MATCH_MODE = 'ext.wordfilter.admin.match_mode';
    case ADMIN_CREATE_BTN = 'ext.wordfilter.admin.create_btn';
    case ADMIN_SETTINGS_TITLE = 'ext.wordfilter.admin.settings_title';
    case ADMIN_ENABLED = 'ext.wordfilter.admin.enabled';
    case ADMIN_REVEAL_TERM = 'ext.wordfilter.admin.reveal_term';
    case ADMIN_SAVE_SETTINGS_BTN = 'ext.wordfilter.admin.save_settings_btn';
    case ADMIN_LIST_TITLE = 'ext.wordfilter.admin.list_title';
    case ADMIN_HITS_TITLE = 'ext.wordfilter.admin.hits_title';
    case ADMIN_TOGGLE_BTN = 'ext.wordfilter.admin.toggle_btn';
    case ADMIN_UPDATE_BTN = 'ext.wordfilter.admin.update_btn';
    case ADMIN_DELETE_BTN = 'ext.wordfilter.admin.delete_btn';
    case ADMIN_ACTIVE = 'ext.wordfilter.admin.active';
    case ADMIN_INACTIVE = 'ext.wordfilter.admin.inactive';
    case MODE_WORD = 'ext.wordfilter.mode.word';
    case MODE_CONTAINS = 'ext.wordfilter.mode.contains';
    case ADMIN_ACTION_MODE = 'ext.wordfilter.admin.action_mode';
    case ACTION_REJECT = 'ext.wordfilter.action.reject';
    case ACTION_FLAG = 'ext.wordfilter.action.flag';
    case ACTION_MASK = 'ext.wordfilter.action.mask';
    case MSG_CREATED = 'ext.wordfilter.msg.created';
    case MSG_UPDATED = 'ext.wordfilter.msg.updated';
    case MSG_DELETED = 'ext.wordfilter.msg.deleted';
    case MSG_SETTINGS_SAVED = 'ext.wordfilter.msg.settings_saved';
    case ERROR_REJECTED_GENERIC = 'ext.wordfilter.error.rejected_generic';
    case ERROR_REJECTED_REVEALED = 'ext.wordfilter.error.rejected_revealed';
    case ROUTE_ADMIN_INDEX = 'ext.wordfilter.route.admin_index';
    case ROUTE_ADMIN_STORE = 'ext.wordfilter.route.admin_store';
    case ROUTE_ADMIN_UPDATE = 'ext.wordfilter.route.admin_update';
    case ROUTE_ADMIN_TOGGLE = 'ext.wordfilter.route.admin_toggle';
    case ROUTE_ADMIN_DELETE = 'ext.wordfilter.route.admin_delete';
    case ROUTE_ADMIN_SETTINGS = 'ext.wordfilter.route.admin_settings';

    public function label(): string
    {
        return $this->value;
    }
}
