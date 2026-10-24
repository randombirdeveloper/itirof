<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\Locale;
use DateTimeImmutable;
use DateTimeInterface;

interface LocalizedDateInterface
{
    public function nowUtc(): DateTimeImmutable;

    public function format(DateTimeInterface|string $date, ?Locale $locale = null, ?string $timezone = null): string;

    public function iso8601(DateTimeInterface|string $date): string;
}
