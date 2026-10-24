<?php

declare(strict_types=1);

namespace App\DTO\Response;

final readonly class UserResponse
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public string $statusLabelKey,
        public string $createdAtIso,
    ) {}
}
