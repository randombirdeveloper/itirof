<?php

declare(strict_types=1);

namespace App\Kernel\Providers;

use App\Contracts\ContainerInterface;
use App\Contracts\ContentScreenerInterface;
use App\Contracts\HttpClientInterface;
use App\Contracts\RedirectGuardInterface;
use App\Contracts\SanitizerInterface;
use App\Contracts\SeoInterface;
use App\Contracts\ServiceProviderInterface;
use App\Contracts\SluggerInterface;
use App\Contracts\SupportRegistryInterface;
use App\Contracts\UploaderInterface;
use App\Security\RedirectGuard;
use App\Services\ContentScreener;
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
    }

    public function boot(ContainerInterface $container): void {}
}
