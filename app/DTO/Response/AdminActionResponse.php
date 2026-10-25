<?php

declare(strict_types=1);

namespace App\DTO\Response;

use App\Contracts\ResponseDtoInterface;

final readonly class AdminActionResponse implements ResponseDtoInterface
{
    public function __construct(
        public string $action,
        public string $target,
        public string $status = 'ok',
    ) {}

    public function toArray(): array
    {
        return [
            'action' => $this->action,
            'target' => $this->target,
            'status' => $this->status,
        ];
    }
}
