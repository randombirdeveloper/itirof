<?php

declare(strict_types=1);

namespace App\Enums;

enum FailedJobColumn: string
{
    case ID = 'id';
    case JOB_ID = 'job_id';
    case QUEUE = 'queue';
    case JOB_KEY = 'job_key';
    case PAYLOAD_JSON = 'payload_json';
    case ATTEMPTS = 'attempts';
    case MAX_ATTEMPTS = 'max_attempts';
    case ERROR_MESSAGE = 'error_message';
    case FAILED_AT = 'failed_at';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';
    case DELETED_AT = 'deleted_at';
    case VERSION = 'version';

    public function label(): string
    {
        return $this->value;
    }
}
