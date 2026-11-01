<?php

declare(strict_types=1);

namespace Extensions\Askbox\Enums;

enum AskboxRoute: string
{
    case INDEX = 'ext.askbox.index';
    case ANSWER = 'ext.askbox.answer';
    case ADMIN_INDEX = 'ext.askbox.admin.index';
    case ADMIN_STORE = 'ext.askbox.admin.store';
    case ADMIN_TOGGLE = 'ext.askbox.admin.toggle';
    case ADMIN_UPDATE = 'ext.askbox.admin.update';
    case ADMIN_DELETE = 'ext.askbox.admin.delete';

    public function label(): string
    {
        return $this->value;
    }

    public function icon(): string
    {
        return match ($this) {
            self::INDEX, self::ADMIN_INDEX => 'fa-solid fa-comments-question',
            self::ANSWER, self::ADMIN_STORE => 'fa-solid fa-paper-plane',
            self::ADMIN_TOGGLE => 'fa-solid fa-sliders',
            self::ADMIN_UPDATE => 'fa-solid fa-floppy-disk',
            self::ADMIN_DELETE => 'fa-solid fa-trash-can',
        };
    }
}
