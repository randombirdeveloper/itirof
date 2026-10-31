<?php

declare(strict_types=1);

namespace App\Enums;

enum InstallStep: string
{
    case ENVIRONMENT = 'environment';
    case APPEARANCE = 'appearance';
    case ADMIN = 'admin';
    case EXTENSIONS = 'extensions';
    case PROVISION = 'provision';

    public function stepNumber(): int
    {
        return match ($this) {
            self::ENVIRONMENT => 1,
            self::APPEARANCE => 2,
            self::ADMIN => 3,
            self::EXTENSIONS => 4,
            self::PROVISION => 5,
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::ENVIRONMENT => 'fa-solid fa-server',
            self::APPEARANCE => 'fa-solid fa-palette',
            self::ADMIN => 'fa-solid fa-user-shield',
            self::EXTENSIONS => 'fa-solid fa-puzzle-piece',
            self::PROVISION => 'fa-solid fa-database',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::ENVIRONMENT => LangKey::INSTALL_STEP_ENVIRONMENT->value,
            self::APPEARANCE => LangKey::INSTALL_STEP_APPEARANCE->value,
            self::ADMIN => LangKey::INSTALL_STEP_ADMIN->value,
            self::EXTENSIONS => LangKey::INSTALL_STEP_EXTENSIONS->value,
            self::PROVISION => LangKey::INSTALL_STEP_PROVISION->value,
        };
    }
}
