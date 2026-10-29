<?php

declare(strict_types=1);

namespace Extensions\Feed\DTO;

use App\Contracts\ResponseDtoInterface;

final readonly class FeedActionResponse implements ResponseDtoInterface
{
    public function __construct(
        public bool $success,
        public string $message,
    ) {}

    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'message' => $this->message,
        ];
    }
}
