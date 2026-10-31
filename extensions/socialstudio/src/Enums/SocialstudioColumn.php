<?php

declare(strict_types=1);

namespace Extensions\Socialstudio\Enums;

enum SocialstudioColumn: string
{
    case ID = 'id';
    case SLUG = 'slug';
    case TITLE = 'title';
    case ASPECT_RATIO = 'aspect_ratio';
    case GRADIENT_PRESET = 'gradient_preset';
    case TARGET_ID = 'target_id';
    case QUOTE_TEXT = 'quote_text';
    case EXPORT_COUNT = 'export_count';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';

    public function label(): string
    {
        return $this->value;
    }
}
