<?php

declare(strict_types=1);

namespace App\Attributes;

use App\Enums\MiddlewareGroup;
use App\Enums\MiddlewareName;
use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class MiddlewareMeta
{
    public function __construct(
        public MiddlewareName $name,
        public int $priority,
        public MiddlewareGroup $group = MiddlewareGroup::GLOBAL,
    ) {}
}
