<?php

declare(strict_types=1);

namespace App\Kernel\Providers;

use App\Cache\CacheOptimizer;
use App\Contracts\CacheWarmerInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ContentScreenerInterface;
use App\Contracts\HttpClientInterface;
use App\Contracts\JobRegistryInterface;
use App\Contracts\MailerInterface;
use App\Contracts\QueueInterface;
use App\Contracts\RedirectGuardInterface;
use App\Contracts\SanitizerInterface;
use App\Contracts\SchedulerInterface;
use App\Contracts\SeoInterface;
use App\Contracts\ServiceProviderInterface;
use App\Contracts\SluggerInterface;
use App\Contracts\SupportRegistryInterface;
use App\Contracts\UploaderInterface;
use App\Enums\ConfigKey;
use App\Enums\QueueDriver;
use App\Queue\DatabaseQueue;
use App\Queue\JobRegistry;
use App\Queue\Jobs\SendMailJob;
use App\Queue\QueueWorker;
use App\Queue\RedisQueue;
use App\Queue\SyncQueue;
use App\Repositories\FailedJobRepository;
use App\Repositories\QueueJobRepository;
use App\Scheduling\Scheduler;
use App\Security\RedirectGuard;
use App\Services\ContentScreener;
use App\Services\MailerService;
use App\Support\HttpClient;
use App\Support\Sanitizer;
use App\Support\Seo;
use App\Support\Slugger;
use App\Support\SupportRegistry;
use App\Support\Uploader;

final class SupportServiceProvider implements ServiceProviderInterface
{
    public function register(ContainerInterface $container): void
    {
        $container->singleton(Sanitizer::class);
        $container->singleton(SanitizerInterface::class, Sanitizer::class);

        $container->singleton(Slugger::class);
        $container->singleton(SluggerInterface::class, Slugger::class);

        $container->singleton(Seo::class);
        $container->singleton(SeoInterface::class, Seo::class);

        $container->singleton(Uploader::class);
        $container->singleton(UploaderInterface::class, Uploader::class);

        $container->singleton(HttpClient::class);
        $container->singleton(HttpClientInterface::class, HttpClient::class);

        $container->singleton(RedirectGuard::class);
        $container->singleton(RedirectGuardInterface::class, RedirectGuard::class);

        $container->singleton(ContentScreener::class);
        $container->singleton(ContentScreenerInterface::class, ContentScreener::class);

        $container->singleton(SupportRegistry::class);
        $container->singleton(SupportRegistryInterface::class, SupportRegistry::class);

        $container->singleton(QueueJobRepository::class);
        $container->singleton(FailedJobRepository::class);

        $container->singleton(JobRegistry::class);
        $container->singleton(JobRegistryInterface::class, JobRegistry::class);

        $container->singleton(DatabaseQueue::class);
        $container->singleton(RedisQueue::class);
        $container->singleton(SyncQueue::class);

        $container->singleton(QueueInterface::class, static function (ContainerInterface $c): QueueInterface {
            $config = $c->get(ConfigInterface::class);
            $rawDriver = $config instanceof ConfigInterface
                ? $config->getString(ConfigKey::QUEUE_DRIVER, QueueDriver::DATABASE->value)
                : QueueDriver::DATABASE->value;
            $driver = QueueDriver::tryFrom($rawDriver) ?? QueueDriver::DATABASE;

            $resolved = match ($driver) {
                QueueDriver::REDIS => $c->get(RedisQueue::class),
                QueueDriver::SYNC => $c->get(SyncQueue::class),
                QueueDriver::DATABASE => $c->get(DatabaseQueue::class),
            };

            return $resolved instanceof QueueInterface ? $resolved : new DatabaseQueue();
        });

        $container->singleton(QueueWorker::class);
        $container->singleton(Scheduler::class);
        $container->singleton(SchedulerInterface::class, Scheduler::class);

        $container->singleton(CacheOptimizer::class);
        $container->singleton(CacheWarmerInterface::class, CacheOptimizer::class);

        $container->singleton(MailerService::class);
        $container->singleton(MailerInterface::class, MailerService::class);
        $container->singleton(SendMailJob::class);
    }

    public function boot(ContainerInterface $container): void
    {
        if ($container->has(JobRegistryInterface::class)) {
            $registry = $container->get(JobRegistryInterface::class);
            if ($registry instanceof JobRegistryInterface) {
                $registry->register(SendMailJob::JOB_KEY, SendMailJob::class);
            }
        }
    }
}
