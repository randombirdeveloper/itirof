<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\Locale;

interface FormatterInterface
{
    public function number(int|float $number, int $decimals = 0, ?Locale $locale = null): string;

    public function currency(int|float $amount, string $currency = 'USD', ?Locale $locale = null): string;

    public function percent(float $ratio, int $decimals = 0, ?Locale $locale = null): string;
}
