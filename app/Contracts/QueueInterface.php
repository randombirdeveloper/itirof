<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTO\Queue\JobPayload;
use App\Enums\QueueName;

interface QueueInterface
{
    public function push(string $jobKey, array $payload = [], QueueName $queue = QueueName::DEFAULT): string;

    public function later(int $delaySeconds, string $jobKey, array $payload = [], QueueName $queue = QueueName::DEFAULT): string;

    public function reserve(QueueName $queue = QueueName::DEFAULT): ?JobPayload;

    public function ack(string $jobId): void;

    public function release(string $jobId, int $delaySeconds = 0, string $error = ''): void;

    public function fail(string $jobId, string $error): void;

    public function pendingCount(?QueueName $queue = null): int;

    public function failedCount(): int;

    public function failedJobs(int $limit = 50): array;

    public function retryFailed(?string $failedId = null): int;

    public function pruneFailed(int $olderThanSeconds = 604800): int;
}
