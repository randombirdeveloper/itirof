<?php

declare(strict_types=1);

namespace App\Enums;

enum AdminIcon: string
{
    case DASHBOARD = 'fa-solid fa-gauge-high';
    case EXTENSIONS = 'fa-solid fa-puzzle-piece';
    case THEMES = 'fa-solid fa-palette';
    case USERS = 'fa-solid fa-users';
    case ROLES = 'fa-solid fa-user-shield';
    case AUDIT_LOGS = 'fa-solid fa-clipboard-list';
    case LOGIN = 'fa-solid fa-lock';
    case QUEUE = 'fa-solid fa-gears';

    public function label(): string
    {
        return $this->value;
    }
}
