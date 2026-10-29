<?php

declare(strict_types=1);

namespace Extensions\Notification\DTO\Response;

use App\Contracts\ResponseDtoInterface;

final readonly class NotificationActionResponse implements ResponseDtoInterface
{
    public function __construct(
        private string $action,
        private string $message,
        private array $payload = [],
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

