<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\ConfigKey;
use App\Enums\Environment;
use App\Enums\Locale;

interface ConfigInterface
{
    public function get(ConfigKey $key, mixed $default = null): mixed;

    public function getString(ConfigKey $key, string $default = ''): string;

    public function getInt(ConfigKey $key, int $default = 0): int;

    public function getBool(ConfigKey $key, bool $default = false): bool;

    public function getArray(ConfigKey $key, array $default = []): array;

    public function set(ConfigKey $key, mixed $value): void;

    public function environment(): Environment;

    public function defaultLocale(): Locale;

    public function fallbackLocale(): Locale;

    public function supportedLocales(): array;
}
