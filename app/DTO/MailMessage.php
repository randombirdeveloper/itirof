<?php

declare(strict_types=1);

namespace App\DTO;

final readonly class MailMessage
{
    public function __construct(
        public string $to,
        public string $subject,
        public string $body,
        public array $headers = [],
    ) {}

    public function toArray(): array
    {
        return [
            'to' => $this->to,
            'subject' => $this->subject,
            'body' => $this->body,
            'headers' => $this->headers,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            is_string($data['to'] ?? null) ? $data['to'] : '',
            is_string($data['subject'] ?? null) ? $data['subject'] : '',
            is_string($data['body'] ?? null) ? $data['body'] : '',
            is_array($data['headers'] ?? null) ? $data['headers'] : [],
        );
    }
}
