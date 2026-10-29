<?php

declare(strict_types=1);

namespace Extensions\Performance\Enums;

enum PerformancePermission: string
{
    case VIEW = 'performance.view';
    case MANAGE = 'performance.manage';
    case SETTINGS = 'performance.settings';

    public function label(): string
    {
        return $this->value;
    }
}
