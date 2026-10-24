<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\LangKey;
use App\Enums\Locale;

interface TranslatorInterface
{
    public function get(LangKey|string $key, array $params = [], ?Locale $locale = null, string $namespace = 'core'): string;

    public function has(LangKey|string $key, ?Locale $locale = null, string $namespace = 'core'): bool;

    public function locale(): Locale;

    public function setLocale(Locale $locale): void;

    public function registerNamespace(string $namespace, string $langDirectory): void;

    public function unregisterNamespace(string $namespace): void;

    public function allKeys(Locale $locale, string $namespace = 'core'): array;
}
