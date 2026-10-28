<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum ConfessionIcon: string
{
    case ADMIN_NAV = 'fa-solid fa-comments';
    case DEFAULT_ROLE = 'fa-solid fa-user-secret';
    case DEFAULT_CATEGORY = 'fa-solid fa-folder';
    case STETHOSCOPE = 'fa-solid fa-stethoscope';
    case HEART = 'fa-solid fa-heart';
    case KEY = 'fa-solid fa-key';
    case BOOK_OPEN = 'fa-solid fa-book-open';
    case MUG_HOT = 'fa-solid fa-mug-hot';
    case SHIELD_HALVED = 'fa-solid fa-shield-halved';
    case LOCK = 'fa-solid fa-lock';
    case USER_GRADUATE = 'fa-solid fa-user-graduate';
    case GRADUATION_CAP = 'fa-solid fa-graduation-cap';

    public function label(): string
    {
        return $this->value;
    }
}
