<?php

declare(strict_types=1);

namespace App\Kernel\Providers;

use App\Cache\RedisCache;
use App\Config\ConfigRepository;
use App\Contracts\AuditLoggerInterface;
use App\Contracts\AuthorizerInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\CacheStoreInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\RateLimiterInterface;
use App\Contracts\ServiceProviderInterface;
use App\Contracts\SessionInterface;
use App\Enums\Environment;
use App\Security\CsrfGuard;
use App\Security\RateLimiter;
use App\Security\SessionManager;
use App\Services\AuditLogger;
use App\Services\Authorizer;
use App\Services\AuthService;
use App\Services\EmailVerificationService;
use App\Services\PasswordResetService;
use App\Services\UserService;
use App\View\TwigRenderer;
use Psr\SimpleCache\CacheInterface;

final class SecurityServiceProvider implements ServiceProviderInterface
{
    public function register(ContainerInterface $container): void
    {
        $container->singleton(RedisCache::class, static function (ContainerInterface $c): RedisCache {
            $config = $c->get(ConfigInterface::class);

            return new RedisCache($config instanceof ConfigInterface ? $config : new ConfigRepository());
        });
        $container->singleton(CacheStoreInterface::class, RedisCache::class);
        $container->singleton(CacheInterface::class, RedisCache::class);

        $container->singleton(SessionManager::class);
        $container->singleton(SessionInterface::class, SessionManager::class);

        $container->singleton(CsrfGuard::class);
        $container->singleton(CsrfGuardInterface::class, CsrfGuard::class);

        $container->singleton(RateLimiter::class);
        $container->singleton(RateLimiterInterface::class, RateLimiter::class);

        $container->singleton(AuditLogger::class);
        $container->singleton(AuditLoggerInterface::class, AuditLogger::class);

        $container->singleton(AuthService::class);
        $container->singleton(AuthServiceInterface::class, AuthService::class);

        $container->singleton(Authorizer::class);
        $container->singleton(AuthorizerInterface::class, Authorizer::class);

        $container->singleton(PasswordResetService::class);
        $container->singleton(EmailVerificationService::class);
        $container->singleton(UserService::class);
    }

    public function boot(ContainerInterface $container): void
    {
        $config = $container->get(ConfigInterface::class);
        if ($config instanceof ConfigInterface && $config->environment() === Environment::TESTING && $container->has(CacheStoreInterface::class)) {
            $cache = $container->get(CacheStoreInterface::class);
            if ($cache instanceof CacheStoreInterface) {
                $cache->clear();
            }
        }
        if ($container->has(TwigRenderer::class) && $container->has(CsrfGuardInterface::class)) {
            $twig = $container->get(TwigRenderer::class);
            $csrf = $container->get(CsrfGuardInterface::class);
            if ($twig instanceof TwigRenderer && $csrf instanceof CsrfGuardInterface) {
                $twig->setCsrfTokenProvider(static fn(): string => $csrf->token());
            }
        }
    }
}
