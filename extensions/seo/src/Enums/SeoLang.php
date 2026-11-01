<?php

declare(strict_types=1);

namespace Extensions\Seo\Enums;

enum SeoLang: string
{
    case ADMIN_NAV_LABEL = 'ext.seo.admin.nav_label';
    case ADMIN_TITLE = 'ext.seo.admin.title';
    case TAB_RULES = 'ext.seo.admin.tab_rules';
    case TAB_REDIRECTS = 'ext.seo.admin.tab_redirects';
    case TAB_SETTINGS = 'ext.seo.admin.tab_settings';
    case DEFAULT_ROBOTS = 'ext.seo.admin.default_robots';
    case SAVE_SETTINGS_BTN = 'ext.seo.admin.save_settings_btn';
    case ADD_REDIRECT_BTN = 'ext.seo.admin.add_redirect_btn';
    case ADD_RULE_BTN = 'ext.seo.admin.add_rule_btn';
    case UPDATE_BTN = 'ext.seo.admin.update_btn';
    case RULE_ADDED = 'ext.seo.admin.rule_added';
    case RULE_UPDATED = 'ext.seo.admin.rule_updated';
    case RULE_DELETED = 'ext.seo.admin.rule_deleted';
    case REDIRECT_ADDED = 'ext.seo.admin.redirect_added';
    case REDIRECT_UPDATED = 'ext.seo.admin.redirect_updated';
    case REDIRECT_DELETED = 'ext.seo.admin.redirect_deleted';
    case SETTINGS_SAVED = 'ext.seo.admin.settings_saved';
    case SITEMAP_REGENERATED = 'ext.seo.admin.sitemap_regenerated';

    case ROUTE_SITEMAP = 'ext.seo.route.sitemap';
    case ROUTE_ROBOTS = 'ext.seo.route.robots';
    case ROUTE_ADMIN_INDEX = 'ext.seo.route.admin_index';
    case ROUTE_ADMIN_RULES_STORE = 'ext.seo.route.admin_rules_store';
    case ROUTE_ADMIN_RULES_UPDATE = 'ext.seo.route.admin_rules_update';
    case ROUTE_ADMIN_RULES_DELETE = 'ext.seo.route.admin_rules_delete';
    case ROUTE_ADMIN_REDIRECTS_STORE = 'ext.seo.route.admin_redirects_store';
    case ROUTE_ADMIN_REDIRECTS_UPDATE = 'ext.seo.route.admin_redirects_update';
    case ROUTE_ADMIN_REDIRECTS_DELETE = 'ext.seo.route.admin_redirects_delete';
    case ROUTE_ADMIN_SETTINGS_UPDATE = 'ext.seo.route.admin_settings_update';

    public function label(): string
    {
        return $this->value;
    }
}
