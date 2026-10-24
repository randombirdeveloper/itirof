<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\Locale;

interface SluggerInterface
{
    public function slugify(string $text, ?Locale $locale = null): string;
}
