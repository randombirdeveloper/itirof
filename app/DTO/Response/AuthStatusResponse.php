<?php

declare(strict_types=1);

namespace App\DTO\Response;

use App\Contracts\ResponseDtoInterface;

final readonly class AuthStatusResponse implements ResponseDtoInterface
{
    public function __construct(
        public string $status,
        public string $messageKey,
    ) {}

    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'messageKey' => $this->messageKey,
        ];
    }
}
