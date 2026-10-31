<?php

declare(strict_types=1);

namespace Extensions\Socialstudio\Enums;

enum SocialstudioPermission: string
{
    case VIEW = 'socialstudio.view';
    case MANAGE = 'socialstudio.manage';

    public function label(): string
    {
        return $this->value;
    }
}
