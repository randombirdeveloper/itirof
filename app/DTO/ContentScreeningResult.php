<?php

declare(strict_types=1);

namespace App\DTO;

use App\Enums\ScreeningDecision;

final readonly class ContentScreeningResult
{
    public function __construct(
        public ScreeningDecision $decision,
        public ?string $field = null,
        public ?string $langKey = null,
        public ?string $source = null,
        public array $params = [],
        public ?string $translationNamespace = null,
    ) {}

    public static function allowed(): self
    {
        return new self(ScreeningDecision::ALLOWED);
    }

    public static function flagged(string $source, ?string $field = null): self
    {
        return new self(ScreeningDecision::FLAGGED, $field, null, $source);
    }

    public static function rejected(
        string $field,
        string $langKey,
        string $source,
        array $params = [],
        ?string $translationNamespace = null,
    ): self {
        return new self(ScreeningDecision::REJECTED, $field, $langKey, $source, $params, $translationNamespace);
    }

    public function isRejected(): bool
    {
        return $this->decision === ScreeningDecision::REJECTED;
    }

    public function isFlagged(): bool
    {
        return $this->decision === ScreeningDecision::FLAGGED;
    }
}
