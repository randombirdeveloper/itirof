<?php

declare(strict_types=1);

namespace Extensions\Auth\Enums;

enum AuthView: string
{
    case LOGIN = 'auth/login.twig';
    case REGISTER = 'auth/register.twig';
    case FORGOT = 'auth/forgot-password.twig';
    case ADMIN = 'auth/admin.twig';
    case COMPONENT_CARD = 'components/auth-card.twig';

    public function label(): string
    {
        return $this->value;
    }
}
