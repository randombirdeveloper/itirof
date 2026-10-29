<?php

declare(strict_types=1);

namespace Extensions\Media\Enums;

enum MediaColumn: string
{
    case ID = 'id';
    case UUID = 'uuid';
    case FILENAME = 'filename';
    case ORIGINAL_NAME = 'original_name';
    case MIME_TYPE = 'mime_type';
    case SIZE_BYTES = 'size_bytes';
    case WIDTH = 'width';
    case HEIGHT = 'height';
    case SHA256_HASH = 'sha256_hash';
    case UPLOADED_BY = 'uploaded_by';
    case MEDIA_ITEM_ID = 'media_item_id';
    case LOCALE = 'locale';
    case ALT_TEXT = 'alt_text';
    case CAPTION = 'caption';
    case VARIANT_KEY = 'variant_key';
    case SETTING_KEY = 'setting_key';
    case SETTING_VALUE = 'setting_value';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';

    public function label(): string
    {
        return $this->value;
    }
}

