<?php

declare(strict_types=1);

namespace App\Enums;

enum ExtensionStatus: string
{
    case AVAILABLE = 'available';
    case INSTALLED = 'installed';
    case ATTACHED = 'attached';
    case DETACHED = 'detached';
    case FAILED = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::AVAILABLE => LangKey::EXTENSION_STATUS_AVAILABLE->value,
            self::INSTALLED => LangKey::EXTENSION_STATUS_INSTALLED->value,
            self::ATTACHED => LangKey::EXTENSION_STATUS_ATTACHED->value,
            self::DETACHED => LangKey::EXTENSION_STATUS_DETACHED->value,
            self::FAILED => LangKey::EXTENSION_STATUS_FAILED->value,
        };
    }
}
