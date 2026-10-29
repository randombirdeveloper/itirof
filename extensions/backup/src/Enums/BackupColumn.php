<?php

declare(strict_types=1);

namespace Extensions\Backup\Enums;

enum BackupColumn: string
{
    case ID = 'id';
    case FILENAME = 'filename';
    case LABEL = 'label';
    case SIZE_BYTES = 'size_bytes';
    case CHECKSUM_SHA256 = 'checksum_sha256';
    case RECORD_COUNT = 'record_count';
    case CREATED_BY = 'created_by';
    case SETTING_KEY = 'setting_key';
    case SETTING_VALUE = 'setting_value';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';

    public function label(): string
    {
        return $this->value;
    }
}
