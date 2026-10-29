<?php

declare(strict_types=1);

namespace Extensions\Performance\Enums;

enum PerformanceLang: string
{
    case ADMIN_TITLE = 'ext.performance.admin.title';
    case ADMIN_NAV_LABEL = 'ext.performance.admin.nav_label';
    case CACHE_PURGED = 'ext.performance.admin.cache_purged';
    case SETTINGS_SAVED = 'ext.performance.admin.settings_saved';
    case METRIC_SAVED = 'ext.performance.api.metric_saved';
    case ROUTE_ADMIN_INDEX = 'ext.performance.routes.admin_index';
    case ROUTE_ADMIN_PURGE = 'ext.performance.routes.admin_purge';
    case ROUTE_ADMIN_SETTINGS = 'ext.performance.routes.admin_settings';
    case ROUTE_ACTIONS_BEACON = 'ext.performance.routes.actions_beacon';

    public function label(): string
    {
        return $this->value;
    }
}
