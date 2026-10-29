<?php

declare(strict_types=1);

namespace Extensions\Seo\Enums;

enum SeoColumn: string
{
    case ID = 'id';
    case SETTING_KEY = 'setting_key';
    case SETTING_VALUE = 'setting_value';
    case PATH_PATTERN = 'path_pattern';
    case TITLE = 'title';
    case DESCRIPTION = 'description';
    case KEYWORDS = 'keywords';
    case ROBOTS = 'robots';
    case OG_IMAGE = 'og_image';
    case SOURCE_PATH = 'source_path';
    case TARGET_URL = 'target_url';
    case STATUS_CODE = 'status_code';
    case HIT_COUNT = 'hit_count';
    case IS_ACTIVE = 'is_active';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';

    public function label(): string
    {
        return $this->value;
    }
}
