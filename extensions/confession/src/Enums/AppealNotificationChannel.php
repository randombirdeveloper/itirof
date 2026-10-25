<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum AppealNotificationChannel: string
{
    case EMAIL_AND_CODE = 'email_and_code';
    case TRACKING_CODE_ONLY = 'tracking_code_only';

    public function label(): string
    {
        return match ($this) {
            self::EMAIL_AND_CODE => ConfessionLang::APPEAL_NOTIFY_EMAIL_AND_CODE->value,
            self::TRACKING_CODE_ONLY => ConfessionLang::APPEAL_NOTIFY_CODE_ONLY->value,
        };
    }
}
