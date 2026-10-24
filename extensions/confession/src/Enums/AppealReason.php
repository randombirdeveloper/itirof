<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum AppealReason: string
{
    case PERSONAL_DATA = 'personal_data';
    case DEFAMATION = 'defamation';
    case PRIVACY = 'privacy';
    case COPYRIGHT = 'copyright';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::PERSONAL_DATA => ConfessionLang::APPEAL_REASON_PERSONAL_DATA->value,
            self::DEFAMATION => ConfessionLang::APPEAL_REASON_DEFAMATION->value,
            self::PRIVACY => ConfessionLang::APPEAL_REASON_PRIVACY->value,
            self::COPYRIGHT => ConfessionLang::APPEAL_REASON_COPYRIGHT->value,
            self::OTHER => ConfessionLang::APPEAL_REASON_OTHER->value,
        };
    }
}
