<?php

declare(strict_types=1);

namespace App\DTO\Response;

use App\Contracts\ResponseDtoInterface;

final readonly class AdminSessionPingResponse implements ResponseDtoInterface
{
    public function __construct(
        public string $status,
        public int $remainingSeconds,
        public string $csrfToken,
    ) {}

    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'remaining_seconds' => $this->remainingSeconds,
            'csrf_token' => $this->csrfToken,
        ];
    }
}
