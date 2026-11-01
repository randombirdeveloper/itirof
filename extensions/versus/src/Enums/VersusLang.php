<?php

declare(strict_types=1);

namespace Extensions\Versus\Enums;

enum VersusLang: string
{
    case UI_TITLE = 'ext.versus.ui.title';
    case UI_SUBTITLE = 'ext.versus.ui.subtitle';
    case ADMIN_NAV_LABEL = 'ext.versus.admin.nav_label';
    case ADMIN_TITLE = 'ext.versus.admin.title';
    case ADMIN_SUBTITLE = 'ext.versus.admin.subtitle';
    case ROUTE_INDEX = 'ext.versus.route.index';
    case ROUTE_VOTE = 'ext.versus.route.vote';
    case ROUTE_ADMIN_INDEX = 'ext.versus.route.admin_index';
    case ROUTE_ADMIN_STORE = 'ext.versus.route.admin_store';
    case ROUTE_ADMIN_UPDATE = 'ext.versus.route.admin_update';
    case ROUTE_ADMIN_DELETE = 'ext.versus.route.admin_delete';
    case FLASH_VOTED = 'ext.versus.flash.voted';
    case FLASH_DUEL_SAVED = 'ext.versus.flash.duel_saved';
    case FLASH_DUEL_DELETED = 'ext.versus.flash.duel_deleted';

    public function label(): string
    {
        return $this->value;
    }
}
