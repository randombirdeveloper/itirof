<?php

declare(strict_types=1);

namespace Extensions\TwoFactor\DTO\Response;

use App\Contracts\ResponseDtoInterface;

final readonly class TwoFactorActionResponse implements ResponseDtoInterface
{
    public function __construct(
        public string $status,
        public string $message,
        public array $data = [],
    ) {}

    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'message' => $this->message,
            'data' => $this->data,
        ];
    }
}
