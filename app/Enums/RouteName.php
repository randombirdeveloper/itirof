<?php

declare(strict_types=1);

namespace App\Enums;

enum RouteName: string
{
    case HOME = 'home';
    case ABOUT = 'about';
    case HEALTH = 'health';
    case USER_PROFILE = 'user.profile';
    case AUTH_LOGIN = 'auth.login';
    case AUTH_REGISTER = 'auth.register';
    case AUTH_LOGOUT = 'auth.logout';
    case EXT_EXAMPLE_STATUS = 'example.status';

    public function slugKey(): LangKey
    {
        return match ($this) {
            self::HOME => LangKey::ROUTE_HOME,
            self::ABOUT => LangKey::ROUTE_ABOUT,
            self::HEALTH => LangKey::ROUTE_HEALTH,
            self::USER_PROFILE => LangKey::ROUTE_USER_PROFILE,
            self::AUTH_LOGIN => LangKey::ROUTE_AUTH_LOGIN,
            self::AUTH_REGISTER => LangKey::ROUTE_AUTH_REGISTER,
            self::AUTH_LOGOUT => LangKey::ROUTE_AUTH_LOGOUT,
            self::EXT_EXAMPLE_STATUS => LangKey::ROUTE_EXT_EXAMPLE,
        };
    }

    public function label(): string
    {
        return $this->slugKey()->value;
    }
}
