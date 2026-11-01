<?php

declare(strict_types=1);

namespace Extensions\Askbox\Enums;

enum AskboxLang: string
{
    case UI_TITLE = 'ext.askbox.ui.title';
    case UI_SUBTITLE = 'ext.askbox.ui.subtitle';
    case ADMIN_NAV_LABEL = 'ext.askbox.admin.nav_label';
    case ADMIN_TITLE = 'ext.askbox.admin.title';
    case ADMIN_SUBTITLE = 'ext.askbox.admin.subtitle';
    case ROUTE_INDEX = 'ext.askbox.route.index';
    case ROUTE_ANSWER = 'ext.askbox.route.answer';
    case ROUTE_ADMIN_INDEX = 'ext.askbox.route.admin_index';
    case ROUTE_ADMIN_STORE = 'ext.askbox.route.admin_store';
    case ROUTE_ADMIN_TOGGLE = 'ext.askbox.route.admin_toggle';
    case ROUTE_ADMIN_UPDATE = 'ext.askbox.route.admin_update';
    case ROUTE_ADMIN_DELETE = 'ext.askbox.route.admin_delete';
    case FLASH_ANSWER_SAVED = 'ext.askbox.flash.answer_saved';
    case FLASH_QUESTION_SAVED = 'ext.askbox.flash.question_saved';
    case FLASH_QUESTION_DELETED = 'ext.askbox.flash.question_deleted';

    public function label(): string
    {
        return $this->value;
    }
}
