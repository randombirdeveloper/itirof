<?php

declare(strict_types=1);

namespace Tests\Integration\Queue;

use App\Console\ConsoleKernel;
use App\Contracts\CacheStoreInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\ConnectionInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\JobHandlerInterface;
use App\Contracts\JobRegistryInterface;
use App\Contracts\ScheduledTaskInterface;
use App\Contracts\SchedulerInterface;
use App\Database\MigrationRunner;
use App\DTO\Queue\JobPayload;
use App\Enums\ConfigKey;
use App\Enums\HookName;
use App\Enums\QueueName;
use App\Exceptions\ValidationException;
use App\Kernel\Application;
use App\Queue\DatabaseQueue;
use App\Queue\QueueWorker;
use App\Queue\RedisQueue;
use App\Queue\SyncQueue;
use App\Scheduling\CronExpression;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class QueueAndSchedulerIntegrationTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $this->app = new Application();
        $this->app->boot();

        $conn = $this->app->container()->get(ConnectionInterface::class);
        $migrations = $this->app->container()->get(MigrationRunner::class);
        self::assertInstanceOf(ConnectionInterface::class, $conn);
        self::assertInstanceOf(MigrationRunner::class, $migrations);

        if ($conn->driver() !== 'sqlite') {
            $migrations->rollback();
        }
        $migrations->migrate();
    }

    public function test_database_queue_push_reserve_ack_backoff_fail_retry_and_prune(): void
    {
        $registry = $this->app->container()->get(JobRegistryInterface::class);
        $queue = $this->app->container()->get(DatabaseQueue::class);
        $worker = $this->app->container()->get(QueueWorker::class);
        $hooks = $this->app->container()->get(HookDispatcherInterface::class);
        $config = $this->app->container()->get(ConfigInterface::class);

        self::assertInstanceOf(JobRegistryInterface::class, $registry);
        self::assertInstanceOf(DatabaseQueue::class, $queue);
        self::assertInstanceOf(QueueWorker::class, $worker);
        self::assertInstanceOf(HookDispatcherInterface::class, $hooks);
        self::assertInstanceOf(ConfigInterface::class, $config);

        $config->set(ConfigKey::QUEUE_MAX_ATTEMPTS, 2);
        $config->set(ConfigKey::QUEUE_BACKOFF_SECONDS, 1);

        $successHandler = new class implements JobHandlerInterface {
            public array $log = [];

            public function key(): string
            {
                return 'core.test_success';
            }

            public function handle(JobPayload $job): void
            {
                $this->log[] = $job->payload['message'] ?? '';
            }
        };
        $registry->register('core.test_success', $successHandler);

        $jobId = $queue->push('core.test_success', ['message' => 'hello-queue'], QueueName::DEFAULT);
        self::assertNotEmpty($jobId);
        self::assertSame(1, $queue->pendingCount(QueueName::DEFAULT));

        $processed = $worker->workBatch(QueueName::DEFAULT, 10);
        self::assertSame(1, $processed);
        self::assertSame(['hello-queue'], $successHandler->log);
        self::assertSame(0, $queue->pendingCount(QueueName::DEFAULT));

        $failedEvents = [];
        $hooks->addAction(HookName::QUEUE_JOB_FAILED, static function (\App\Hooks\HookContext $context) use (&$failedEvents): void {
            $failedEvents[] = $context->all();
        });

        $registry->register('core.test_fail', new class implements JobHandlerInterface {
            public function key(): string
            {
                return 'core.test_fail';
            }

            public function handle(JobPayload $job): void
            {
                throw new RuntimeException('Simulated handler crash');
            }
        });

        $failJobId = $queue->push('core.test_fail', ['id' => 42], QueueName::MODERATION);
        $reservedFirst = $queue->reserve(QueueName::MODERATION);
        self::assertInstanceOf(JobPayload::class, $reservedFirst);
        self::assertSame(1, $reservedFirst->attempts);
        self::assertFalse($worker->process($reservedFirst));
        self::assertSame(0, $queue->failedCount());

        $queue->release($failJobId, 0, 'Retry immediately');
        $reservedSecond = $queue->reserve(QueueName::MODERATION);
        self::assertInstanceOf(JobPayload::class, $reservedSecond);
        self::assertSame(2, $reservedSecond->attempts);
        self::assertFalse($worker->process($reservedSecond));

        self::assertSame(1, $queue->failedCount());
        self::assertCount(1, $failedEvents);

        $requeued = $queue->retryFailed($failJobId);
        self::assertSame(1, $requeued);
        self::assertSame(0, $queue->failedCount());
        self::assertSame(1, $queue->pendingCount(QueueName::MODERATION));

        $queue->fail($failJobId, 'Manual fail for prune');
        self::assertSame(1, $queue->failedCount());
        self::assertSame(1, $queue->pruneFailed(0));
        self::assertSame(0, $queue->failedCount());
    }

    public function test_redis_queue_and_sync_queue_and_allowlist_security_guards(): void
    {
        $registry = $this->app->container()->get(JobRegistryInterface::class);
        $redisQueue = $this->app->container()->get(RedisQueue::class);
        $syncQueue = $this->app->container()->get(SyncQueue::class);
        $cache = $this->app->container()->get(CacheStoreInterface::class);

        self::assertInstanceOf(JobRegistryInterface::class, $registry);
        self::assertInstanceOf(RedisQueue::class, $redisQueue);
        self::assertInstanceOf(SyncQueue::class, $syncQueue);
        self::assertInstanceOf(CacheStoreInterface::class, $cache);
        $cache->clear();

        $inlineHandler = new class implements JobHandlerInterface {
            public bool $flag = false;

            public function key(): string
            {
                return 'ext.inline_task';
            }

            public function handle(JobPayload $job): void
            {
                $this->flag = ($job->payload['ok'] ?? false) === true;
            }
        };
        $registry->register('ext.inline_task', $inlineHandler, 'Extensions\\Demo');

        $syncQueue->push('ext.inline_task', ['ok' => true]);
        self::assertTrue($inlineHandler->flag);

        $redisJobId = $redisQueue->push('ext.inline_task', ['ok' => true], QueueName::NOTIFICATIONS);
        self::assertSame(1, $redisQueue->pendingCount(QueueName::NOTIFICATIONS));

        $reserved = $redisQueue->reserve(QueueName::NOTIFICATIONS);
        self::assertInstanceOf(JobPayload::class, $reserved);
        self::assertSame($redisJobId, $reserved->id);
        $redisQueue->ack($redisJobId);
        self::assertSame(0, $redisQueue->pendingCount(QueueName::NOTIFICATIONS));

        $registry->removeByExtension('Extensions\\Demo');
        self::assertFalse($registry->has('ext.inline_task'));

        try {
            $redisQueue->push('App\\Entities\\User', []);
            self::fail('Expected ValidationException for class name in jobKey');
        } catch (ValidationException $exception) {
            self::assertNotEmpty($exception->errors);
        }

        try {
            $registry->resolve('unregistered.job');
            self::fail('Expected ValidationException for unregistered jobKey');
        } catch (ValidationException $exception) {
            self::assertNotEmpty($exception->errors);
        }
    }

    public function test_cron_expression_scheduler_and_cli_commands(): void
    {
        $scheduler = $this->app->container()->get(SchedulerInterface::class);
        $kernel = $this->app->container()->get(ConsoleKernel::class);
        self::assertInstanceOf(SchedulerInterface::class, $scheduler);
        self::assertInstanceOf(ConsoleKernel::class, $kernel);

        $time = new DateTimeImmutable('2026-10-28T03:00:00Z', new DateTimeZone('UTC'));
        self::assertTrue(CronExpression::isDue('* * * * *', $time));
        self::assertTrue(CronExpression::isDue('0 3 * * *', $time));
        self::assertTrue(CronExpression::isDue('*/15 1-5 * * 0-6', $time));
        self::assertFalse(CronExpression::isDue('30 4 * * *', $time));

        $dueTask = new class implements ScheduledTaskInterface {
            public array $ran = [];

            public function key(): string
            {
                return 'test.always_due';
            }

            public function cronExpression(): string
            {
                return '* * * * *';
            }

            public function run(): void
            {
                $this->ran[] = 'executed';
            }
        };
        $scheduler->register($dueTask, 'Extensions\\Temp');

        $dueKeys = $scheduler->runDue($time);
        self::assertContains('test.always_due', $dueKeys);
        self::assertSame(['executed'], $dueTask->ran);

        $scheduler->removeByExtension('Extensions\\Temp');
        self::assertSame([], $scheduler->runDue($time));

        self::assertSame(0, $kernel->handle(['bin/console', 'queue:work'])['exitCode']);
        self::assertSame(0, $kernel->handle(['bin/console', 'queue:failed'])['exitCode']);
        self::assertSame(0, $kernel->handle(['bin/console', 'queue:retry'])['exitCode']);
        self::assertSame(0, $kernel->handle(['bin/console', 'queue:prune'])['exitCode']);
        self::assertSame(0, $kernel->handle(['bin/console', 'schedule:run'])['exitCode']);
    }

    public function test_async_aimoderation_enqueues_job_and_resolves_pending_confession(): void
    {
        $extManager = $this->app->container()->get(\App\Extensions\ExtensionManager::class);
        $queue = $this->app->container()->get(DatabaseQueue::class);
        $worker = $this->app->container()->get(QueueWorker::class);
        $hooks = $this->app->container()->get(HookDispatcherInterface::class);

        self::assertInstanceOf(\App\Extensions\ExtensionManager::class, $extManager);
        self::assertInstanceOf(DatabaseQueue::class, $queue);
        self::assertInstanceOf(QueueWorker::class, $worker);
        self::assertInstanceOf(HookDispatcherInterface::class, $hooks);

        foreach (['menu', 'pagebuilder', 'confession', 'aimoderation'] as $slug) {
            $extManager->install($slug);
            $extManager->attach($slug);
        }

        $aiSettings = $this->app->container()->get(\Extensions\Aimoderation\Repositories\AimoderationSettingRepository::class);
        self::assertInstanceOf(\Extensions\Aimoderation\Repositories\AimoderationSettingRepository::class, $aiSettings);
        $aiSettings->upsert('enabled', '1');
        $aiSettings->upsert('execution_mode', 'async');
        $aiSettings->upsert('failure_policy', 'allow');

        $aiService = $this->app->container()->get(\Extensions\Aimoderation\Services\AimoderationService::class);
        self::assertInstanceOf(\Extensions\Aimoderation\Services\AimoderationService::class, $aiService);

        $subject = new \App\DTO\ContentScreeningSubject(
            'confession.create',
            ['title' => 'Async Screening Title', 'body' => 'Async screening body text'],
            \App\Enums\Locale::EN,
        );
        $initial = $aiService->screen(\App\DTO\ContentScreeningResult::allowed(), $subject);
        self::assertTrue($initial->isFlagged());
        self::assertSame(1, $queue->pendingCount(QueueName::MODERATION));

        $resolvedEvents = [];
        $hooks->addAction(HookName::CONTENT_SCREEN_RESOLVED, static function (\App\Hooks\HookContext $ctx) use (&$resolvedEvents): void {
            $resolvedEvents[] = $ctx->all();
        });

        self::assertSame(1, $worker->workBatch(QueueName::MODERATION, 5));
        self::assertCount(1, $resolvedEvents);
        self::assertSame('allowed', $resolvedEvents[0]['decision'] ?? '');

        $mailer = $this->app->container()->get(\App\Contracts\MailerInterface::class);
        self::assertInstanceOf(\App\Contracts\MailerInterface::class, $mailer);
        $mailer->queue(new \App\DTO\MailMessage('campus@example.com', 'Test Subject', 'Hello Body'));
        self::assertSame(1, $worker->workBatch(QueueName::NOTIFICATIONS, 5));
        self::assertCount(1, $mailer->sentMessages());
    }
}
