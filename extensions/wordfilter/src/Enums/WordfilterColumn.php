<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\Enums;

enum WordfilterColumn: string
{
    case ID = 'id';
    case TERM = 'term';
    case NORMALIZED_TERM = 'normalized_term';
    case MATCH_MODE = 'match_mode';
    case IS_ACTIVE = 'is_active';
    case HIT_COUNT = 'hit_count';
    case SETTING_KEY = 'setting_key';
    case SETTING_VALUE = 'setting_value';
    case TERM_ID = 'term_id';
    case CONTEXT_TYPE = 'context_type';
    case FIELD_NAME = 'field_name';
    case CONTENT_HASH = 'content_hash';
    case VERSION = 'version';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';

    public function label(): string
    {
        return $this->value;
    }
}
