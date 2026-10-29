<?php

declare(strict_types=1);

namespace Extensions\Media\Enums;

enum MediaPermission: string
{
    case VIEW = 'media.view';
    case UPLOAD = 'media.upload';
    case DELETE = 'media.delete';
    case SETTINGS = 'media.settings';

    public function label(): string
    {
        return $this->value;
    }
}

