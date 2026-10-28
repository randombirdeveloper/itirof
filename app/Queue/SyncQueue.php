<?php

declare(strict_types=1);

namespace App\Queue;

use App\Contracts\ErrorHandlerInterface;
use App\Contracts\JobRegistryInterface;
use App\Contracts\QueueInterface;
use App\DTO\Queue\JobPayload;
use App\Enums\LogChannel;
use App\Enums\QueueName;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

final readonly class SyncQueue implements QueueInterface
{
    public function __construct(
        private JobRegistryInterface $registry = new JobRegistry(),
        private DatabaseQueue $fallback = new DatabaseQueue(),
        private ?ErrorHandlerInterface $errorHandler = null,
    ) {}

    public function push(string $jobKey, array $payload = [], QueueName $queue = QueueName::DEFAULT): string
    {
        return $this->later(0, $jobKey, $payload, $queue);
    }

    public function later(int $delaySeconds, string $jobKey, array $payload = [], QueueName $queue = QueueName::DEFAULT): string
    {
        JobPayload::assertSafeJobKey($jobKey);
        $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM);
        $jobId = bin2hex(random_bytes(16));

        $job = new JobPayload(
            id: $jobId,
            jobKey: $jobKey,
            queue: $queue,
            payload: $payload,
            attempts: 1,
            maxAttempts: 1,
            availableAt: $now,
            createdAt: $now,
        );

        try {
            $handler = $this->registry->resolve($jobKey);
            $handler->handle($job);
        } catch (Throwable $exception) {
            $this->errorHandler?->report($exception, LogChannel::QUEUE->value);
            $this->fallback->recordFailure($job, $exception->getMessage());
        }

        return $jobId;
    }

    public function reserve(QueueName $queue = QueueName::DEFAULT): ?JobPayload
    {
        return null;
    }

    public function ack(string $jobId): void {}

    public function release(string $jobId, int $delaySeconds = 0, string $error = ''): void {}

    public function fail(string $jobId, string $error): void
    {
        $this->fallback->fail($jobId, $error);
    }

    public function pendingCount(?QueueName $queue = null): int
    {
        return 0;
    }

    public function failedCount(): int
    {
        return $this->fallback->failedCount();
    }

    public function failedJobs(int $limit = 50): array
    {
        return $this->fallback->failedJobs($limit);
    }

    public function retryFailed(?string $failedId = null): int
    {
        return $this->fallback->retryFailed($failedId);
    }

    public function pruneFailed(int $olderThanSeconds = 604800): int
    {
        return $this->fallback->pruneFailed($olderThanSeconds);
    }
}
