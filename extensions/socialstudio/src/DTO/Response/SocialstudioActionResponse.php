<?php

declare(strict_types=1);

namespace Extensions\Socialstudio\DTO\Response;

use App\Contracts\ResponseDtoInterface;

final readonly class SocialstudioActionResponse implements ResponseDtoInterface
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
