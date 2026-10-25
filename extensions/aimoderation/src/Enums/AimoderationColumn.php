<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Enums;

enum AimoderationColumn: string
{
    case ID = 'id';
    case SETTING_KEY = 'setting_key';
    case SETTING_VALUE = 'setting_value';
    case CONTENT_HASH = 'content_hash';
    case PROVIDER = 'provider';
    case MODEL = 'model';
    case DECISION = 'decision';
    case TOP_CATEGORY = 'top_category';
    case MAX_SCORE = 'max_score';
    case SCORES_JSON = 'scores_json';
    case LATENCY_MS = 'latency_ms';
    case USAGE_DATE = 'usage_date';
    case REQUEST_COUNT = 'request_count';
    case REJECTED_COUNT = 'rejected_count';
    case FLAGGED_COUNT = 'flagged_count';
    case ERROR_COUNT = 'error_count';
    case VERSION = 'version';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';

    public function label(): string
    {
        return $this->value;
    }
}
