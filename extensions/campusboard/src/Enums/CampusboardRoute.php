<?php

declare(strict_types=1);

namespace Extensions\Campusboard\Enums;

enum CampusboardRoute: string
{
    case INDEX = 'ext.campusboard.index';
    case STORE = 'ext.campusboard.store';
    case ADMIN_INDEX = 'ext.campusboard.admin.index';
    case ADMIN_RESOLVE = 'ext.campusboard.admin.resolve';
    case ADMIN_UPDATE = 'ext.campusboard.admin.update';
    case ADMIN_DELETE = 'ext.campusboard.admin.delete';

    public function label(): string
    {
        return $this->value;
    }

    public function icon(): string
    {
        return match ($this) {
            self::INDEX, self::ADMIN_INDEX => 'fa-solid fa-clipboard-list',
            self::STORE => 'fa-solid fa-plus',
            self::ADMIN_RESOLVE => 'fa-solid fa-check',
            self::ADMIN_UPDATE => 'fa-solid fa-floppy-disk',
            self::ADMIN_DELETE => 'fa-solid fa-trash-can',
        };
    }
}
