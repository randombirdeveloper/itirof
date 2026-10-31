<?php

declare(strict_types=1);

namespace Extensions\Gamification\DTO\Response;

use App\Contracts\ResponseDtoInterface;

final readonly class GamificationActionResponse implements ResponseDtoInterface
{
    public function __construct(
        public string $action,
        public string $message,
        public array $data = [],
    ) {}

    public function toArray(): array
    {
        return [
            'status' => 'ok',
            'action' => $this->action,
            'message' => $this->message,
            'data' => $this->data,
        ];
    }
}
