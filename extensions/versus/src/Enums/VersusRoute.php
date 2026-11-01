<?php

declare(strict_types=1);

namespace Extensions\Versus\Enums;

enum VersusRoute: string
{
    case INDEX = 'ext.versus.index';
    case VOTE = 'ext.versus.vote';
    case ADMIN_INDEX = 'ext.versus.admin.index';
    case ADMIN_STORE = 'ext.versus.admin.store';
    case ADMIN_UPDATE = 'ext.versus.admin.update';
    case ADMIN_DELETE = 'ext.versus.admin.delete';

    public function label(): string
    {
        return $this->value;
    }

    public function icon(): string
    {
        return match ($this) {
            self::INDEX, self::ADMIN_INDEX => 'fa-solid fa-bolt',
            self::VOTE => 'fa-solid fa-check-to-slot',
            self::ADMIN_STORE => 'fa-solid fa-plus',
            self::ADMIN_UPDATE => 'fa-solid fa-floppy-disk',
            self::ADMIN_DELETE => 'fa-solid fa-trash-can',
        };
    }
}
