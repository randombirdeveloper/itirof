<?php

declare(strict_types=1);

namespace App\Enums;

enum QueueJobColumn: string
{
    case ID = 'id';
    case JOB_ID = 'job_id';
    case QUEUE = 'queue';
    case JOB_KEY = 'job_key';
    case PAYLOAD_JSON = 'payload_json';
    case STATUS = 'status';
    case ATTEMPTS = 'attempts';
    case MAX_ATTEMPTS = 'max_attempts';
    case AVAILABLE_AT = 'available_at';
    case RESERVED_AT = 'reserved_at';
    case LAST_ERROR = 'last_error';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';
    case DELETED_AT = 'deleted_at';
    case VERSION = 'version';

    public function label(): string
    {
        return $this->value;
    }
}
