<?php

declare(strict_types=1);

namespace Extensions\TwoFactor\Enums;

enum TwoFactorRoute: string
{
    case CHALLENGE = 'twofactor.challenge';
    case VERIFY = 'twofactor.verify';
    case ENROLL = 'twofactor.enroll';
    case DISABLE = 'twofactor.disable';
    case ADMIN_INDEX = 'twofactor.admin.index';
    case ADMIN_SETTINGS = 'twofactor.admin.settings';
    case ADMIN_RESET_USER = 'twofactor.admin.reset_user';

    public function label(): string
    {
        return $this->value;
    }

    public function icon(): string
    {
        return 'fa-solid fa-shield-halved';
    }
}
