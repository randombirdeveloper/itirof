<?php

declare(strict_types=1);

namespace Extensions\Socialstudio\Enums;

enum SocialstudioLang: string
{
    case UI_TITLE = 'ext.socialstudio.ui.title';
    case ADMIN_NAV_LABEL = 'ext.socialstudio.admin.nav_label';
    case ADMIN_TITLE = 'ext.socialstudio.admin.title';
    case ADMIN_SUBTITLE = 'ext.socialstudio.admin.subtitle';
    case ROUTE_CARD = 'ext.socialstudio.route.card';
    case ROUTE_ADMIN_INDEX = 'ext.socialstudio.route.admin_index';
    case ROUTE_ADMIN_STORE = 'ext.socialstudio.route.admin_store';
    case ROUTE_ADMIN_UPDATE = 'ext.socialstudio.route.admin_update';
    case ROUTE_ADMIN_DELETE = 'ext.socialstudio.route.admin_delete';
    case FLASH_TEMPLATE_SAVED = 'ext.socialstudio.flash.template_saved';
    case FLASH_TEMPLATE_DELETED = 'ext.socialstudio.flash.template_deleted';

    public function label(): string
    {
        return $this->value;
    }
}
