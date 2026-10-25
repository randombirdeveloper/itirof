<?php

declare(strict_types=1);

namespace Extensions\Report\Enums;

enum ReportColumn: string
{
    case ID = 'id';
    case SLUG = 'slug';
    case SEVERITY = 'severity';
    case IS_ACTIVE = 'is_active';
    case SORT_ORDER = 'sort_order';
    case CATEGORY_ID = 'category_id';
    case LOCALE = 'locale';
    case NAME = 'name';
    case DESCRIPTION = 'description';
    case TARGET_TYPE = 'target_type';
    case TARGET_ID = 'target_id';
    case TOP_CATEGORY_ID = 'top_category_id';
    case REPORT_COUNT = 'report_count';
    case MAX_SEVERITY = 'max_severity';
    case STATUS = 'status';
    case TARGET_TITLE = 'target_title';
    case TARGET_EXCERPT = 'target_excerpt';
    case TARGET_URL = 'target_url';
    case RESOLUTION_NOTE = 'resolution_note';
    case RESOLVED_BY = 'resolved_by';
    case CASE_ID = 'case_id';
    case REPORTER_HASH = 'reporter_hash';
    case DETAILS = 'details';
    case SETTING_KEY = 'setting_key';
    case SETTING_VALUE = 'setting_value';
    case VERSION = 'version';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';

    public function label(): string
    {
        return $this->value;
    }
}
