<?php

declare(strict_types=1);

namespace Extensions\Notification\Enums;

enum NotificationColumn: string
{
    case ID = 'id';
    case RECIPIENT_USER_ID = 'recipient_user_id';
    case TYPE = 'type';
    case TITLE = 'title';
    case BODY = 'body';
    case TARGET_URL = 'target_url';
    case IS_READ = 'is_read';
    case READ_AT = 'read_at';
    case USER_ID = 'user_id';
    case MUTE_COMMENTS = 'mute_comments';
    case MUTE_REACTIONS = 'mute_reactions';
    case MUTE_SYSTEM = 'mute_system';
    case SETTING_KEY = 'setting_key';
    case SETTING_VALUE = 'setting_value';
    case CREATED_AT = 'created_at';
    case UPDATED_AT = 'updated_at';

    public function label(): string
    {
        return $this->value;
    }
}

