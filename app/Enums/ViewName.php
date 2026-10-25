<?php

declare(strict_types=1);

namespace App\Enums;

enum ViewName: string
{
    case LAYOUT = 'layout.twig';
    case HOME = 'home.twig';
    case USER_SHOW = 'user/show.twig';
    case FORM_INPUT = 'components/form/input.twig';
    case FORM_TEXTAREA = 'components/form/textarea.twig';
    case FORM_SELECT = 'components/form/select.twig';
    case FORM_CHECKBOX = 'components/form/checkbox.twig';

    public function label(): string
    {
        return $this->value;
    }
}
