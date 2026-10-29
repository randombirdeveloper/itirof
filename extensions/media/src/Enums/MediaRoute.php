<?php

declare(strict_types=1);

namespace Extensions\Media\Enums;

enum MediaRoute: string
{
    case ADMIN_INDEX = 'media.admin.index';
    case ADMIN_UPLOAD = 'media.admin.upload';
    case ADMIN_UPDATE = 'media.admin.update';
    case ADMIN_DELETE = 'media.admin.delete';
    case ADMIN_SETTINGS = 'media.admin.settings';

    public function label(): string
    {
        return $this->value;
    }

    public function icon(): string
    {
        return 'fa-solid fa-photo-film';
    }
}

