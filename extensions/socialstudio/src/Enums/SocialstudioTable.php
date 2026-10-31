<?php

declare(strict_types=1);

namespace Extensions\Socialstudio\Enums;

enum SocialstudioTable: string
{
    case TEMPLATES = 'ss_templates';
    case EXPORTS = 'ss_exports';

    public function label(): string
    {
        return $this->value;
    }
}
