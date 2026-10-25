<?php

declare(strict_types=1);

namespace Extensions\Franchise\DTO\Response;

use App\Contracts\ResponseDtoInterface;

final readonly class FranchiseActionResponse implements ResponseDtoInterface
{
    public function __construct(
        public bool $ok,
        public string $message,
        public array $data = [],
    ) {}

    public function toArray(): array
    {
        return [
            'ok' => $this->ok,
            'message' => $this->message,
            'data' => $this->data,
        ];
    }
}
