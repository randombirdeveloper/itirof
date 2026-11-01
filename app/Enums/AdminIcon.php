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
    case SYSTEM = 'fa-solid fa-server';
    case MODERATION = 'fa-solid fa-shield-halved';
    case CONTENT = 'fa-solid fa-layer-group';
    case COMMUNITY = 'fa-solid fa-comments';
    case ACTION_VIEW = 'fa-solid fa-eye';
    case ACTION_CREATE = 'fa-solid fa-circle-plus';
    case ACTION_UPDATE = 'fa-solid fa-pen-to-square';
    case ACTION_DELETE = 'fa-solid fa-trash-can';
    case ACTION_PUBLISH = 'fa-solid fa-paper-plane';
    case ACTION_MANAGE = 'fa-solid fa-sliders';
    case ACTION_MODERATE = 'fa-solid fa-gavel';
    case ACTION_SETTINGS = 'fa-solid fa-gear';
    case ACTION_SECURITY = 'fa-solid fa-key';
    case PLUS = 'fa-solid fa-plus';
    case BACK = 'fa-solid fa-arrow-left';
    case CIRCLE_DOT = 'fa-solid fa-circle-dot';

    public function label(): string
    {
        return $this->value;
    }
}
