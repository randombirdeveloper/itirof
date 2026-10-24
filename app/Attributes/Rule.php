<?php

declare(strict_types=1);

namespace App\Attributes;

use App\Enums\RuleName;
use Attribute;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class Rule
{
    public function __construct(
        public RuleName $name,
        public int|string|null $parameter = null,
    ) {}
}
