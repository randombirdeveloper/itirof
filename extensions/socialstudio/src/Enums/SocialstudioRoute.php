<?php

declare(strict_types=1);

namespace Extensions\Socialstudio\Enums;

enum SocialstudioRoute: string
{
    case CARD = 'ext.socialstudio.card';
    case ADMIN_INDEX = 'ext.socialstudio.admin.index';
    case ADMIN_STORE = 'ext.socialstudio.admin.store';

    public function label(): string
    {
        return $this->value;
    }

    public function icon(): string
    {
        return match ($this) {
            self::CARD, self::ADMIN_INDEX => 'fa-solid fa-wand-magic-sparkles',
            self::ADMIN_STORE => 'fa-solid fa-plus',
        };
    }
}
