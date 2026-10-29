<?php

declare(strict_types=1);

namespace Extensions\Media\Enums;

enum MediaTable: string
{
    case ITEMS = 'md_items';
    case ITEM_TRANSLATIONS = 'md_item_translations';
    case VARIANTS = 'md_variants';
    case SETTINGS = 'md_settings';

    public function label(): string
    {
        return $this->value;
    }
}

