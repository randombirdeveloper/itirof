<?php

declare(strict_types=1);

namespace App\DTO\Queue;

use App\Enums\LangKey;
use App\Enums\QueueName;
use App\Exceptions\ValidationException;

final readonly class JobPayload
{
    public function __construct(
        public string $id,
        public string $jobKey,
        public QueueName $queue = QueueName::DEFAULT,
        public array $payload = [],
        public int $attempts = 0,
        public int $maxAttempts = 3,
        public string $availableAt = '',
        public string $createdAt = '',
    ) {
        self::assertSafeJobKey($this->jobKey);
    }

    public static function assertSafeJobKey(string $jobKey): void
    {
        if ($jobKey === '' || str_contains($jobKey, '\\') || preg_match('/^[a-z0-9_.-]+$/', $jobKey) !== 1) {
            throw new ValidationException([
                'job_key' => [LangKey::VALIDATION_REQUIRED->value],
            ]);
        }
    }

    public function withAttempts(int $attempts, string $availableAt = ''): self
    {
        return new self(
            id: $this->id,
            jobKey: $this->jobKey,
            queue: $this->queue,
            payload: $this->payload,
            attempts: $attempts,
            maxAttempts: $this->maxAttempts,
            availableAt: $availableAt !== '' ? $availableAt : $this->availableAt,
            createdAt: $this->createdAt,
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'job_key' => $this->jobKey,
            'queue' => $this->queue->value,
            'payload' => $this->payload,
            'attempts' => $this->attempts,
            'max_attempts' => $this->maxAttempts,
            'available_at' => $this->availableAt,
            'created_at' => $this->createdAt,
        ];
    }

    public static function fromArray(array $data): self
    {
        $id = is_string($data['id'] ?? null) ? $data['id'] : '';
        $jobKey = is_string($data['job_key'] ?? null) ? $data['job_key'] : '';
        self::assertSafeJobKey($jobKey);

        $rawQueue = is_string($data['queue'] ?? null) ? $data['queue'] : QueueName::DEFAULT->value;
        $queue = QueueName::tryFrom($rawQueue) ?? QueueName::DEFAULT;
        $payload = is_array($data['payload'] ?? null) ? $data['payload'] : [];
        $attempts = is_numeric($data['attempts'] ?? null) ? max(0, (int) $data['attempts']) : 0;
        $maxAttempts = is_numeric($data['max_attempts'] ?? null) ? max(1, (int) $data['max_attempts']) : 3;
        $availableAt = is_string($data['available_at'] ?? null) ? $data['available_at'] : '';
        $createdAt = is_string($data['created_at'] ?? null) ? $data['created_at'] : '';

        return new self(
            id: $id,
            jobKey: $jobKey,
            queue: $queue,
            payload: $payload,
            attempts: $attempts,
            maxAttempts: $maxAttempts,
            availableAt: $availableAt,
            createdAt: $createdAt,
        );
    }
}
