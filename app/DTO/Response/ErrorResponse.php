<?php

declare(strict_types=1);

namespace App\DTO\Response;

use App\Contracts\ResponseDtoInterface;

final readonly class ErrorResponse implements ResponseDtoInterface
{
    public function __construct(
        public int $status,
        public string $error,
        public string $message,
        public array $errors = [],
    ) {}

    public function toArray(): array
    {
        $data = [
            'status' => $this->status,
            'error' => $this->error,
            'message' => $this->message,
        ];

        if ($this->errors !== []) {
            $data['errors'] = $this->errors;
        }

        return $data;
    }
}
