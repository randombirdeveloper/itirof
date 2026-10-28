<?php

declare(strict_types=1);

namespace App\Enums;

enum QueueName: string
{
    case DEFAULT = 'default';
    case MODERATION = 'moderation';
    case NOTIFICATIONS = 'notifications';
    case MEDIA = 'media';
    case BACKUP = 'backup';

    public function label(): string
    {
        return $this->value;
    }
}
