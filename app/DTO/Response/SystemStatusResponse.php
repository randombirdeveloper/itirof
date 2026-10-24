<?php

declare(strict_types=1);

namespace App\DTO\Response;

use App\Contracts\ResponseDtoInterface;

final readonly class SystemStatusResponse implements ResponseDtoInterface
{
    public function __construct(
        public string $status,
        public string $environment,
        public string $locale,
    ) {}

    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'environment' => $this->environment,
            'locale' => $this->locale,
        ];
    }
}
