<?php

declare(strict_types=1);

namespace App\Queue;

use App\Cache\FileCache;
use App\Config\ConfigRepository;
use App\Contracts\CacheStoreInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\QueueInterface;
use App\Contracts\SiteContextInterface;
use App\DTO\Queue\JobPayload;
use App\Enums\CacheKey;
use App\Enums\ConfigKey;
use App\Enums\JobStatus;
use App\Enums\Locale;
use App\Enums\LogChannel;
use App\Enums\QueueName;
use App\Support\SiteContext;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

final readonly class RedisQueue implements QueueInterface
{
    public function __construct(
        private CacheStoreInterface $cache = new FileCache(),
        private DatabaseQueue $fallback = new DatabaseQueue(),
        private ConfigInterface $config = new ConfigRepository(),
        private SiteContextInterface $siteContext = new SiteContext(),
        private ?ErrorHandlerInterface $errorHandler = null,
    ) {}

    public function push(string $jobKey, array $payload = [], QueueName $queue = QueueName::DEFAULT): string
    {
        return $this->later(0, $jobKey, $payload, $queue);
    }

    public function later(int $delaySeconds, string $jobKey, array $payload = [], QueueName $queue = QueueName::DEFAULT): string
    {
        JobPayload::assertSafeJobKey($jobKey);
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $available = $delaySeconds > 0 ? $now->modify('+' . $delaySeconds . ' seconds') : $now;
        $jobId = bin2hex(random_bytes(16));
        $maxAttempts = max(1, $this->config->getInt(ConfigKey::QUEUE_MAX_ATTEMPTS, 3));

        $job = new JobPayload(
            id: $jobId,
            jobKey: $jobKey,
            queue: $queue,
            payload: $payload,
            attempts: 0,
            maxAttempts: $maxAttempts,
            availableAt: $available->format(DATE_ATOM),
            createdAt: $now->format(DATE_ATOM),
        );

        try {
            $this->syncCacheContext();
            $record = $job->toArray();
            $record['status'] = JobStatus::PENDING->value;
            $this->cache->setScoped(CacheKey::QUEUE, 'job.' . $jobId, $record, 604800);

            $index = $this->readIndex($queue);
            $index[] = $jobId;
            $this->writeIndex($queue, $index);

            return $jobId;
        } catch (Throwable $exception) {
            $this->errorHandler?->report($exception, LogChannel::QUEUE->value);

            return $this->fallback->later($delaySeconds, $jobKey, $payload, $queue);
        }
    }

    public function reserve(QueueName $queue = QueueName::DEFAULT): ?JobPayload
    {
        try {
            $this->syncCacheContext();
            $nowAtom = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM);
            $index = $this->readIndex($queue);
            foreach ($index as $jobId) {
                if (!is_string($jobId) || $jobId === '') {
                    continue;
                }
                $raw = $this->cache->getScoped(CacheKey::QUEUE, 'job.' . $jobId);
                if (!is_array($raw)) {
                    continue;
                }
                $status = is_string($raw['status'] ?? null) ? $raw['status'] : JobStatus::PENDING->value;
                $availableAt = is_string($raw['available_at'] ?? null) ? $raw['available_at'] : '';
                if ($status !== JobStatus::PENDING->value || ($availableAt !== '' && $availableAt > $nowAtom)) {
                    continue;
                }
                $attempts = is_numeric($raw['attempts'] ?? null) ? ((int) $raw['attempts']) + 1 : 1;
                $raw['status'] = JobStatus::RESERVED->value;
                $raw['attempts'] = $attempts;
                $this->cache->setScoped(CacheKey::QUEUE, 'job.' . $jobId, $raw, 604800);

                return JobPayload::fromArray($raw);
            }
        } catch (Throwable $exception) {
            $this->errorHandler?->report($exception, LogChannel::QUEUE->value);

            return $this->fallback->reserve($queue);
        }

        return $this->fallback->reserve($queue);
    }

    public function ack(string $jobId): void
    {
        try {
            $this->syncCacheContext();
            $raw = $this->cache->getScoped(CacheKey::QUEUE, 'job.' . $jobId);
            if (is_array($raw)) {
                $qName = QueueName::tryFrom(is_string($raw['queue'] ?? null) ? $raw['queue'] : '') ?? QueueName::DEFAULT;
                $this->removeFromIndex($qName, $jobId);
                $this->cache->deleteScoped(CacheKey::QUEUE, 'job.' . $jobId);
            }
        } catch (Throwable $exception) {
            $this->errorHandler?->report($exception, LogChannel::QUEUE->value);
        }

        $this->fallback->ack($jobId);
    }

    public function release(string $jobId, int $delaySeconds = 0, string $error = ''): void
    {
        try {
            $this->syncCacheContext();
            $raw = $this->cache->getScoped(CacheKey::QUEUE, 'job.' . $jobId);
            if (is_array($raw)) {
                $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
                $available = $delaySeconds > 0 ? $now->modify('+' . $delaySeconds . ' seconds') : $now;
                $raw['status'] = JobStatus::PENDING->value;
                $raw['available_at'] = $available->format(DATE_ATOM);
                $raw['last_error'] = $error;
                $this->cache->setScoped(CacheKey::QUEUE, 'job.' . $jobId, $raw, 604800);

                return;
            }
        } catch (Throwable $exception) {
            $this->errorHandler?->report($exception, LogChannel::QUEUE->value);
        }

        $this->fallback->release($jobId, $delaySeconds, $error);
    }

    public function fail(string $jobId, string $error): void
    {
        try {
            $this->syncCacheContext();
            $raw = $this->cache->getScoped(CacheKey::QUEUE, 'job.' . $jobId);
            if (is_array($raw)) {
                $payload = JobPayload::fromArray($raw);
                $this->removeFromIndex($payload->queue, $jobId);
                $this->cache->deleteScoped(CacheKey::QUEUE, 'job.' . $jobId);
                $this->fallback->recordFailure($payload, $error);

                return;
            }
        } catch (Throwable $exception) {
            $this->errorHandler?->report($exception, LogChannel::QUEUE->value);
        }

        $this->fallback->fail($jobId, $error);
    }

    public function pendingCount(?QueueName $queue = null): int
    {
        $queues = $queue !== null ? [$queue] : QueueName::cases();
        $count = 0;

        try {
            $this->syncCacheContext();
            foreach ($queues as $q) {
                foreach ($this->readIndex($q) as $jobId) {
                    if (!is_string($jobId)) {
                        continue;
                    }
                    $raw = $this->cache->getScoped(CacheKey::QUEUE, 'job.' . $jobId);
                    if (is_array($raw) && ($raw['status'] ?? null) === JobStatus::PENDING->value) {
                        $count++;
                    }
                }
            }
        } catch (Throwable $exception) {
            $this->errorHandler?->report($exception, LogChannel::QUEUE->value);
        }

        return $count + $this->fallback->pendingCount($queue);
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

    private function syncCacheContext(): void
    {
        $this->cache->setContext($this->siteContext->host(), Locale::EN);
    }

    private function readIndex(QueueName $queue): array
    {
        $raw = $this->cache->getScoped(CacheKey::QUEUE, 'idx.' . $queue->value, []);

        return is_array($raw) ? array_values(array_filter($raw, 'is_string')) : [];
    }

    private function writeIndex(QueueName $queue, array $ids): void
    {
        $unique = [];
        foreach ($ids as $id) {
            if (is_string($id) && $id !== '' && !in_array($id, $unique, true)) {
                $unique[] = $id;
            }
        }
        $this->cache->setScoped(CacheKey::QUEUE, 'idx.' . $queue->value, $unique, 604800);
    }

    private function removeFromIndex(QueueName $queue, string $jobId): void
    {
        $filtered = [];
        foreach ($this->readIndex($queue) as $id) {
            if (is_string($id) && $id !== $jobId) {
                $filtered[] = $id;
            }
        }
        $this->writeIndex($queue, $filtered);
    }
}
