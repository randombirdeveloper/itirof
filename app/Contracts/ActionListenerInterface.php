<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Hooks\HookContext;

interface ActionListenerInterface
{
    public function handle(HookContext $context): mixed;
}
