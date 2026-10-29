<?php

declare(strict_types=1);

namespace Extensions\Notification\Enums;

enum NotificationPermission: string
{
    case VIEW = 'notification.view';
    case MANAGE = 'notification.manage';

    public function label(): string
    {
        return $this->value;
    }
}

