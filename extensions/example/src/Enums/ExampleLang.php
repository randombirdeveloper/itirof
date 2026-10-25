<?php

declare(strict_types=1);

namespace Extensions\Example\Enums;

enum ExampleLang: string
{
    case BADGE = 'ext.example.badge';
    case TITLE = 'ext.example.title';
    public function label(): string
    {
        return $this->value;
    }
}
