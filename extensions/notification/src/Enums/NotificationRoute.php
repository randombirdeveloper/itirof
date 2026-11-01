<?php

declare(strict_types=1);

namespace Extensions\Notification\Enums;

enum NotificationRoute: string
{
    case FEED = 'notification.feed';
    case READ = 'notification.read';
    case READ_ALL = 'notification.read_all';
    case PREFERENCES = 'notification.preferences';
    case ADMIN_INDEX = 'notification.admin.index';
    case ADMIN_BROADCAST = 'notification.admin.broadcast';
    case ADMIN_SETTINGS = 'notification.admin.settings';
    case ADMIN_DELETE = 'notification.admin.delete';

    public function label(): string
    {
        return $this->value;
    }

    public function icon(): string
    {
        return 'fa-solid fa-bell';
    }
}
