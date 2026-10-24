<?php

declare(strict_types=1);

namespace Extensions\Confession\Enums;

enum ApplicantType: string
{
    case AUTHOR = 'author';
    case AFFECTED_PERSON = 'affected_person';
    case LEGAL_REPRESENTATIVE = 'legal_representative';

    public function label(): string
    {
        return match ($this) {
            self::AUTHOR => ConfessionLang::APPLICANT_AUTHOR->value,
            self::AFFECTED_PERSON => ConfessionLang::APPLICANT_AFFECTED_PERSON->value,
            self::LEGAL_REPRESENTATIVE => ConfessionLang::APPLICANT_LEGAL_REP->value,
        };
    }
}
