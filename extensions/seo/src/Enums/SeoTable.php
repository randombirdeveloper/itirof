<?php

declare(strict_types=1);

namespace Extensions\Seo\Enums;

enum SeoTable: string
{
    case SETTINGS = 'se_settings';
    case META_RULES = 'se_meta_rules';
    case REDIRECTS = 'se_redirects';

    public function label(): string
    {
        return $this->value;
    }
}
