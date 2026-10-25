<?php

declare(strict_types=1);

namespace Extensions\Example\Enums;

enum ExampleView: string
{
    case BADGE = 'badge.twig';
    public function label(): string
    {
        return $this->value;
    }
}
