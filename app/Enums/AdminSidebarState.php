<?php

declare(strict_types=1);

namespace App\Enums;

enum AdminSidebarState: string
{
    case EXPANDED = 'expanded';
    case ICONS_ONLY = 'icons';
    case COLLAPSED = 'collapsed';

    public function label(): string
    {
        return match ($this) {
            self::EXPANDED => LangKey::ADMIN_SIDEBAR_EXPANDED->value,
            self::ICONS_ONLY => LangKey::ADMIN_SIDEBAR_ICONS->value,
            self::COLLAPSED => LangKey::ADMIN_SIDEBAR_COLLAPSED->value,
        };
    }
}
