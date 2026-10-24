<?php

declare(strict_types=1);

namespace Extensions\Confession\DTO\Response;

use App\Contracts\ResponseDtoInterface;

final readonly class ConfessionActionResponse implements ResponseDtoInterface
{
    public function __construct(
        public string $action,
        public string $message,
        public array $payload = [],
    ) {}

    public function toArray(): array
    {
        return [
            'status' => 'ok',
            'action' => $this->action,
            'message' => $this->message,
            'data' => $this->payload,
        ];
    }
}
