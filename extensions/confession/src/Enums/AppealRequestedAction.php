<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum AppealRequestedAction: string
{
    case FULL_REMOVAL = 'full_removal';
    case ANONYMIZE_REDACT = 'anonymize_redact';
    case CLOSE_COMMENTS = 'close_comments';
    case CORRECT_INFO = 'correct_info';

    public function label(): string
    {
        return match ($this) {
            self::FULL_REMOVAL => ConfessionLang::APPEAL_ACTION_FULL_REMOVAL->value,
            self::ANONYMIZE_REDACT => ConfessionLang::APPEAL_ACTION_ANONYMIZE_REDACT->value,
            self::CLOSE_COMMENTS => ConfessionLang::APPEAL_ACTION_CLOSE_COMMENTS->value,
            self::CORRECT_INFO => ConfessionLang::APPEAL_ACTION_CORRECT_INFO->value,
        };
    }
}
