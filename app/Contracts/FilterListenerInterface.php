<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Hooks\HookContext;

interface FilterListenerInterface
{
    public function filter(mixed $value, HookContext $context): mixed;
}
