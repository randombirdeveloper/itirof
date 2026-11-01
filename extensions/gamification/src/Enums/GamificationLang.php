<?php

declare(strict_types=1);

namespace Extensions\Gamification\Enums;

enum GamificationLang: string
{
    case UI_TITLE = 'ext.gamification.ui.title';
    case UI_SUBTITLE = 'ext.gamification.ui.subtitle';
    case UI_KARMA_UNIT = 'ext.gamification.ui.karma_unit';
    case UI_STREAK_UNIT = 'ext.gamification.ui.streak_unit';
    case ADMIN_NAV_LABEL = 'ext.gamification.admin.nav_label';
    case ADMIN_TITLE = 'ext.gamification.admin.title';
    case ADMIN_SUBTITLE = 'ext.gamification.admin.subtitle';
    case ROUTE_INDEX = 'ext.gamification.route.index';
    case ROUTE_ADMIN_INDEX = 'ext.gamification.route.admin_index';
    case ROUTE_ADMIN_STORE_BADGE = 'ext.gamification.route.admin_store_badge';
    case ROUTE_ADMIN_UPDATE_BADGE = 'ext.gamification.route.admin_update_badge';
    case ROUTE_ADMIN_DELETE_BADGE = 'ext.gamification.route.admin_delete_badge';
    case ROUTE_ADMIN_UPDATE_PROFILE = 'ext.gamification.route.admin_update_profile';
    case FLASH_BADGE_SAVED = 'ext.gamification.flash.badge_saved';
    case FLASH_BADGE_DELETED = 'ext.gamification.flash.badge_deleted';
    case FLASH_PROFILE_SAVED = 'ext.gamification.flash.profile_saved';

    public function label(): string
    {
        return $this->value;
    }
}
