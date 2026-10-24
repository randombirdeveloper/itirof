<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\HookName;

interface HookDispatcherInterface
{
    public function addAction(
        HookName|string $hook,
        callable|ActionListenerInterface|string $listener,
        int $priority = 50,
        ?string $extensionNamespace = null,
    ): void;

    public function addFilter(
        HookName|string $hook,
        callable|FilterListenerInterface|string $listener,
        int $priority = 50,
        ?string $extensionNamespace = null,
    ): void;

    public function dispatch(HookName|string $hook, array $context = []): array;

    public function filter(HookName|string $hook, mixed $value, array $context = []): mixed;

    public function render(HookName|string $hook, array $context = []): string;

    public function removeByExtension(string $extensionNamespace): void;
}
