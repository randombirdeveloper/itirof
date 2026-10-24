<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Enums\HookName;

final readonly class HookContext
{
    public function __construct(
        public string $hookName,
        private array $payload = [],
    ) {}

    public static function from(HookName|string $hook, array $payload = []): self
    {
        $name = $hook instanceof HookName ? $hook->value : $hook;

        return new self($name, $payload);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->payload[$key] ?? $default;
    }

    public function getString(string $key, string $default = ''): string
    {
        $val = $this->get($key, $default);

        return is_scalar($val) ? (string) $val : $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->payload);
    }

    public function all(): array
    {
        return $this->payload;
    }
}
