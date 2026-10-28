<?php

declare(strict_types=1);

namespace App\Queue;

use App\Config\ConfigRepository;
use App\Contracts\ConfigInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\QueueInterface;
use App\DTO\Queue\JobPayload;
use App\Entities\FailedJob;
use App\Entities\QueueJob;
use App\Enums\ConfigKey;
use App\Enums\FailedJobColumn;
use App\Enums\HookName;
use App\Enums\JobStatus;
use App\Enums\QueueJobColumn;
use App\Enums\QueueName;
use App\Hooks\HookDispatcher;
use App\Repositories\FailedJobRepository;
use App\Repositories\QueueJobRepository;
use DateTimeImmutable;
use DateTimeZone;

final readonly class DatabaseQueue implements QueueInterface
{
    public function __construct(
        private QueueJobRepository $jobs = new QueueJobRepository(),
        private FailedJobRepository $failed = new FailedJobRepository(),
        private ConfigInterface $config = new ConfigRepository(),
        private HookDispatcherInterface $hooks = new HookDispatcher(),
    ) {}

    public function push(string $jobKey, array $payload = [], QueueName $queue = QueueName::DEFAULT): string
    {
        return $this->later(0, $jobKey, $payload, $queue);
    }

    public function later(int $delaySeconds, string $jobKey, array $payload = [], QueueName $queue = QueueName::DEFAULT): string
    {
        JobPayload::assertSafeJobKey($jobKey);
        $jobId = bin2hex(random_bytes(16));
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $available = $delaySeconds > 0 ? $now->modify('+' . $delaySeconds . ' seconds') : $now;
        $maxAttempts = max(1, $this->config->getInt(ConfigKey::QUEUE_MAX_ATTEMPTS, 3));
        $payloadJson = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        $this->jobs->save(new QueueJob([
            QueueJobColumn::JOB_ID->value => $jobId,
            QueueJobColumn::QUEUE->value => $queue->value,
            QueueJobColumn::JOB_KEY->value => $jobKey,
            QueueJobColumn::PAYLOAD_JSON->value => $payloadJson,
            QueueJobColumn::STATUS->value => JobStatus::PENDING->value,
            QueueJobColumn::ATTEMPTS->value => 0,
            QueueJobColumn::MAX_ATTEMPTS->value => $maxAttempts,
            QueueJobColumn::AVAILABLE_AT->value => $available->format(DATE_ATOM),
            QueueJobColumn::RESERVED_AT->value => null,
            QueueJobColumn::LAST_ERROR->value => null,
        ]));

        return $jobId;
    }

    public function reserve(QueueName $queue = QueueName::DEFAULT): ?JobPayload
    {
        $record = $this->jobs->reserveNextDue($queue);

        return $record?->toJobPayload();
    }

    public function ack(string $jobId): void
    {
        $this->jobs->deleteByJobId($jobId);
    }

    public function release(string $jobId, int $delaySeconds = 0, string $error = ''): void
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $available = $delaySeconds > 0 ? $now->modify('+' . $delaySeconds . ' seconds') : $now;
        $this->jobs->releaseJob($jobId, $available->format(DATE_ATOM), $error);
    }

    public function fail(string $jobId, string $error): void
    {
        $record = $this->jobs->findByJobId($jobId);
        if (!$record instanceof QueueJob) {
            return;
        }

        $payload = $record->toJobPayload();
        $this->recordFailure($payload, $error);
        $this->jobs->deleteByJobId($jobId);
    }

    public function recordFailure(JobPayload $payload, string $error): void
    {
        $nowAtom = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM);
        $payloadJson = json_encode($payload->payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        $existing = $this->failed->findByJobId($payload->id);
        if ($existing === null) {
            $this->failed->save(new FailedJob([
                FailedJobColumn::JOB_ID->value => $payload->id,
                FailedJobColumn::QUEUE->value => $payload->queue->value,
                FailedJobColumn::JOB_KEY->value => $payload->jobKey,
                FailedJobColumn::PAYLOAD_JSON->value => $payloadJson,
                FailedJobColumn::ATTEMPTS->value => max(1, $payload->attempts),
                FailedJobColumn::MAX_ATTEMPTS->value => max(1, $payload->maxAttempts),
                FailedJobColumn::ERROR_MESSAGE->value => $error !== '' ? $error : 'Job failed',
                FailedJobColumn::FAILED_AT->value => $nowAtom,
            ]));
        }

        $this->hooks->dispatch(HookName::QUEUE_JOB_FAILED, [
            'job' => $payload,
            'error' => $error,
        ]);
    }

    public function pendingCount(?QueueName $queue = null): int
    {
        return $this->jobs->countPending($queue);
    }

    public function failedCount(): int
    {
        return $this->failed->count();
    }

    public function failedJobs(int $limit = 50): array
    {
        $items = [];
        foreach ($this->failed->listRecent($limit) as $record) {
            if ($record instanceof FailedJob) {
                $items[] = $record->toArray();
            }
        }

        return $items;
    }

    public function retryFailed(?string $failedId = null): int
    {
        if ($failedId !== null && $failedId !== '') {
            $single = $this->failed->findByJobId($failedId);
            if (!$single instanceof FailedJob && ctype_digit($failedId)) {
                $found = $this->failed->find((int) $failedId);
                $single = $found instanceof FailedJob ? $found : null;
            }
            if (!$single instanceof FailedJob) {
                return 0;
            }

            $this->requeueFailedEntity($single);

            return 1;
        }

        $count = 0;
        foreach ($this->failed->findAll() as $record) {
            if ($record instanceof FailedJob) {
                $this->requeueFailedEntity($record);
                $count++;
            }
        }

        return $count;
    }

    public function pruneFailed(int $olderThanSeconds = 604800): int
    {
        $threshold = (new DateTimeImmutable('now', new DateTimeZone('UTC')))
            ->modify('-' . max(0, $olderThanSeconds) . ' seconds')
            ->format(DATE_ATOM);

        return $this->failed->pruneBefore($threshold);
    }

    private function requeueFailedEntity(FailedJob $failedJob): void
    {
        $nowAtom = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM);
        $this->jobs->save(new QueueJob([
            QueueJobColumn::JOB_ID->value => $failedJob->jobId(),
            QueueJobColumn::QUEUE->value => $failedJob->queue()->value,
            QueueJobColumn::JOB_KEY->value => $failedJob->jobKey(),
            QueueJobColumn::PAYLOAD_JSON->value => $failedJob->payloadJson(),
            QueueJobColumn::STATUS->value => JobStatus::PENDING->value,
            QueueJobColumn::ATTEMPTS->value => 0,
            QueueJobColumn::MAX_ATTEMPTS->value => $failedJob->maxAttempts(),
            QueueJobColumn::AVAILABLE_AT->value => $nowAtom,
            QueueJobColumn::RESERVED_AT->value => null,
            QueueJobColumn::LAST_ERROR->value => null,
        ]));
        $this->failed->deleteByJobId($failedJob->jobId());
    }
}
