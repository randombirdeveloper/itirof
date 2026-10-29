<?php

declare(strict_types=1);

namespace Extensions\Performance\DTO;

use App\Contracts\ResponseDtoInterface;

final readonly class PerformanceActionResponse implements ResponseDtoInterface
{
    public function __construct(
        public string $action,
        public string $message,
        public bool $success = true,
        public array $data = [],
    ) {}

    public function toArray(): array
    {
        return [
            'action' => $this->action,
            'message' => $this->message,
            'success' => $this->success,
            'data' => $this->data,
        ];
    }
}
