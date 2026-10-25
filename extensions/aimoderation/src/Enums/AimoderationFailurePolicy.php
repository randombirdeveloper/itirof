<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Enums;

enum AimoderationFailurePolicy: string
{
    case PENDING = 'pending';
    case ALLOW = 'allow';
    case REJECT = 'reject';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => AimoderationLang::POLICY_PENDING->value,
            self::ALLOW => AimoderationLang::POLICY_ALLOW->value,
            self::REJECT => AimoderationLang::POLICY_REJECT->value,
        };
    }
}
