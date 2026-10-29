<?php

declare(strict_types=1);

namespace Extensions\Seo\Enums;

enum SeoIcon: string
{
    case SEO = 'fa-solid fa-chart-line';
    case SITEMAP = 'fa-solid fa-sitemap';
    case REDIRECT = 'fa-solid fa-arrow-right-arrow-left';
    case ROBOTS = 'fa-solid fa-robot';

    public function label(): string
    {
        return $this->value;
    }
}
