<?php

declare(strict_types=1);

namespace Extensions\Notification\Enums;

enum NotificationTable: string
{
    case NOTIFICATIONS = 'nt_notifications';
    case PREFERENCES = 'nt_preferences';
    case SETTINGS = 'nt_settings';

    public function label(): string
    {
        return $this->value;
    }
}

