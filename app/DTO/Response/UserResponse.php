<?php

declare(strict_types=1);

namespace App\DTO\Response;

use App\Contracts\ResponseDtoInterface;

final readonly class UserResponse implements ResponseDtoInterface
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public string $statusLabelKey,
        public string $createdAtIso,
    ) {}

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'statusLabelKey' => $this->statusLabelKey,
            'createdAtIso' => $this->createdAtIso,
        ];
    }
}
