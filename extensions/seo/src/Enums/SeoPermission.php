<?php

declare(strict_types=1);

namespace Extensions\Seo\Enums;

enum SeoPermission: string
{
    case VIEW = 'seo.view';
    case MANAGE = 'seo.manage';
    case SETTINGS = 'seo.settings';

    public function label(): string
    {
        return $this->value;
    }
}
