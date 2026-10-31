<?php

declare(strict_types=1);

namespace Extensions\Askbox\Enums;

enum AskboxPermission: string
{
    case VIEW = 'askbox.view';
    case MANAGE = 'askbox.manage';

    public function label(): string
    {
        return $this->value;
    }
}
