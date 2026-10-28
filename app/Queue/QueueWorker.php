<?php

declare(strict_types=1);

namespace App\Queue;

use App\Config\ConfigRepository;
use App\Contracts\ConfigInterface;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\JobRegistryInterface;
use App\Contracts\LoggerFactoryInterface;
use App\Contracts\QueueInterface;
use App\DTO\Queue\JobPayload;
use App\Enums\ConfigKey;
use App\Enums\LogChannel;
use App\Enums\QueueName;
use Throwable;

final readonly class QueueWorker
{
    public function __construct(
        private QueueInterface $queue = new DatabaseQueue(),
        private JobRegistryInterface $registry = new JobRegistry(),
        private ConfigInterface $config = new ConfigRepository(),
        private ?ErrorHandlerInterface $errorHandler = null,
        private ?LoggerFactoryInterface $loggerFactory = null,
    ) {}

    public function workNext(QueueName $queue = QueueName::DEFAULT): bool
    {
        $job = $this->queue->reserve($queue);
        if (!$job instanceof JobPayload) {
            return false;
        }

        $this->process($job);

        return true;
    }

    public function workBatch(QueueName $queue = QueueName::DEFAULT, int $maxJobs = 50): int
    {
        $limit = max(1, min(500, $maxJobs));
        $processed = 0;

        for ($i = 0; $i < $limit; $i++) {
            if (!$this->workNext($queue)) {
                break;
            }
            $processed++;
        }

        return $processed;
    }

    public function process(JobPayload $job): bool
    {
        try {
            $handler = $this->registry->resolve($job->jobKey);
            $handler->handle($job);
            $this->queue->ack($job->id);
            $this->loggerFactory?->channel(LogChannel::QUEUE)->info('queue.job.completed', [
                'job_id' => $job->id,
                'job_key' => $job->jobKey,
                'queue' => $job->queue->value,
            ]);

            return true;
        } catch (Throwable $exception) {
            $this->errorHandler?->report($exception, LogChannel::QUEUE->value);
            $this->loggerFactory?->channel(LogChannel::QUEUE)->error('queue.job.error', [
                'job_id' => $job->id,
                'job_key' => $job->jobKey,
                'attempts' => $job->attempts,
                'max_attempts' => $job->maxAttempts,
                'error' => $exception->getMessage(),
            ]);

            if ($job->attempts >= $job->maxAttempts) {
                $this->queue->fail($job->id, $exception->getMessage());
            } else {
                $baseBackoff = max(1, $this->config->getInt(ConfigKey::QUEUE_BACKOFF_SECONDS, 5));
                $exponent = max(0, $job->attempts - 1);
                $delay = $baseBackoff * (int) (2 ** $exponent);
                $this->queue->release($job->id, $delay, $exception->getMessage());
            }

            return false;
        }
    }
}
