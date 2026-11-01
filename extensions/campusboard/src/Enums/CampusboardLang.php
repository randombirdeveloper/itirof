<?php

declare(strict_types=1);

namespace Extensions\Campusboard\Enums;

enum CampusboardLang: string
{
    case UI_TITLE = 'ext.campusboard.ui.title';
    case UI_SUBTITLE = 'ext.campusboard.ui.subtitle';
    case ADMIN_NAV_LABEL = 'ext.campusboard.admin.nav_label';
    case ADMIN_TITLE = 'ext.campusboard.admin.title';
    case ADMIN_SUBTITLE = 'ext.campusboard.admin.subtitle';
    case ROUTE_INDEX = 'ext.campusboard.route.index';
    case ROUTE_STORE = 'ext.campusboard.route.store';
    case ROUTE_ADMIN_INDEX = 'ext.campusboard.route.admin_index';
    case ROUTE_ADMIN_RESOLVE = 'ext.campusboard.route.admin_resolve';
    case ROUTE_ADMIN_UPDATE = 'ext.campusboard.route.admin_update';
    case ROUTE_ADMIN_DELETE = 'ext.campusboard.route.admin_delete';
    case FLASH_LISTING_SAVED = 'ext.campusboard.flash.listing_saved';
    case FLASH_LISTING_DELETED = 'ext.campusboard.flash.listing_deleted';

    public function label(): string
    {
        return $this->value;
    }
}
