<?php

declare(strict_types=1);

namespace App\Support;

use App\Contracts\FormatterInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\Locale;
use App\I18n\Translator;

final readonly class Formatter implements FormatterInterface
{
    public function __construct(
        private TranslatorInterface $translator = new Translator(),
    ) {}

    public function number(int|float $number, int $decimals = 0, ?Locale $locale = null): string
    {
        $targetLocale = $locale ?? $this->translator->locale();

        return match ($targetLocale) {
            Locale::TR => number_format((float) $number, $decimals, ',', '.'),
            Locale::EN => number_format((float) $number, $decimals, '.', ','),
        };
    }

    public function currency(int|float $amount, string $currency = 'USD', ?Locale $locale = null): string
    {
        $targetLocale = $locale ?? $this->translator->locale();
        $formatted = $this->number($amount, 2, $targetLocale);
        $code = strtoupper(trim($currency));

        return match ($targetLocale) {
            Locale::TR => $formatted . ' ' . $code,
            Locale::EN => $code . ' ' . $formatted,
        };
    }

    public function percent(float $ratio, int $decimals = 0, ?Locale $locale = null): string
    {
        $targetLocale = $locale ?? $this->translator->locale();
        $formatted = $this->number($ratio * 100, $decimals, $targetLocale);

        return match ($targetLocale) {
            Locale::TR => '%' . $formatted,
            Locale::EN => $formatted . '%',
        };
    }
}
