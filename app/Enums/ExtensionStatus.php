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

    public function label(): LangKey
    {
        return match ($this) {
            self::AVAILABLE => LangKey::EXTENSION_STATUS_AVAILABLE,
            self::INSTALLED => LangKey::EXTENSION_STATUS_INSTALLED,
            self::ATTACHED => LangKey::EXTENSION_STATUS_ATTACHED,
            self::DETACHED => LangKey::EXTENSION_STATUS_DETACHED,
            self::FAILED => LangKey::EXTENSION_STATUS_FAILED,
        };
    }
}
