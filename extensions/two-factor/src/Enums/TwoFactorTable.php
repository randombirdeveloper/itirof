<?php

declare(strict_types=1);

namespace Extensions\TwoFactor\Enums;

enum TwoFactorTable: string
{
    case SECRETS = 'tf_secrets';
    case RECOVERY_CODES = 'tf_recovery_codes';
    case SETTINGS = 'tf_settings';

    public function label(): string
    {
        return $this->value;
    }
}
