<?php

declare(strict_types=1);

namespace App\DTO;

use App\Enums\Locale;

final readonly class ContentScreeningSubject
{
    public function __construct(
        public string $context,
        public array $fields,
        public Locale $locale = Locale::EN,
        public ?int $actorId = null,
        public ?int $targetId = null,
    ) {}
}
