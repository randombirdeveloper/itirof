<?php

declare(strict_types=1);

namespace Extensions\Confession\Listeners;

use App\Contracts\FilterListenerInterface;
use App\Hooks\HookContext;

final class ConfessionComponentDataListener implements FilterListenerInterface
{
    public function filter(mixed $value, HookContext $context): mixed
    {
        return is_array($value) ? $value : [];
    }
}
