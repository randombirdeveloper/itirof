<?php

declare(strict_types=1);

namespace Extensions\Seo\Enums;

enum SeoRoute: string
{
    case SITEMAP = 'seo.sitemap';
    case ROBOTS = 'seo.robots';
    case ADMIN_INDEX = 'admin.seo.index';
    case ADMIN_RULES_STORE = 'admin.seo.rules.store';
    case ADMIN_RULES_UPDATE = 'admin.seo.rules.update';
    case ADMIN_RULES_DELETE = 'admin.seo.rules.delete';
    case ADMIN_REDIRECTS_STORE = 'admin.seo.redirects.store';
    case ADMIN_REDIRECTS_UPDATE = 'admin.seo.redirects.update';
    case ADMIN_REDIRECTS_DELETE = 'admin.seo.redirects.delete';
    case ADMIN_SETTINGS_UPDATE = 'admin.seo.settings.update';

    public function icon(): string
    {
        return match ($this) {
            self::SITEMAP => SeoIcon::SITEMAP->value,
            self::ROBOTS => SeoIcon::ROBOTS->value,
            self::ADMIN_INDEX => SeoIcon::SEO->value,
            self::ADMIN_RULES_STORE, self::ADMIN_RULES_UPDATE, self::ADMIN_RULES_DELETE => SeoIcon::SEO->value,
            self::ADMIN_REDIRECTS_STORE, self::ADMIN_REDIRECTS_UPDATE, self::ADMIN_REDIRECTS_DELETE => SeoIcon::REDIRECT->value,
            self::ADMIN_SETTINGS_UPDATE => SeoIcon::SEO->value,
        };
    }

    public function label(): string
    {
        return $this->value;
    }
}
