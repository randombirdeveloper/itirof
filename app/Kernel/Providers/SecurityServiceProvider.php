<?php

declare(strict_types=1);

namespace App\Kernel\Providers;

use App\Cache\FileCache;
use App\Cache\RedisCache;
use App\Config\ConfigRepository;
use App\Config\FileConfig;
use App\Contracts\AuditLoggerInterface;
use App\Contracts\AuthorizerInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\CacheStoreInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\CspNonceInterface;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\ProofOfWorkInterface;
use App\Contracts\RateLimiterInterface;
use App\Contracts\ServiceProviderInterface;
use App\Contracts\SessionInterface;
use App\Contracts\SiteContextInterface;
use App\Enums\CacheDriver;
use App\Enums\ConfigKey;
use App\Enums\Environment;
use App\Security\CspNonce;
use App\Security\CsrfGuard;
use App\Security\ProofOfWorkGuard;
use App\Security\RateLimiter;
use App\Security\RememberMeService;
use App\Security\SessionManager;
use App\Services\Admin\AdminAccessService;
use App\Services\Admin\AdminAuthService;
use App\Services\Admin\AdminDashboardService;
use App\Services\AuditLogger;
use App\Services\Authorizer;
use App\Services\AuthService;
use App\Services\EmailVerificationService;
use App\Services\InstallService;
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
            $siteContext = $c->has(SiteContextInterface::class) ? $c->get(SiteContextInterface::class) : null;

            return new RedisCache(
                $config instanceof ConfigInterface ? $config : new ConfigRepository(),
                null,
                null,
                $siteContext instanceof SiteContextInterface ? $siteContext : null,
            );
        });

        $container->singleton(FileCache::class, static function (ContainerInterface $c): FileCache {
            $fileConfig = $c->get(FileConfig::class);
            $siteContext = $c->has(SiteContextInterface::class) ? $c->get(SiteContextInterface::class) : null;

            return new FileCache(
                $fileConfig instanceof FileConfig ? $fileConfig : new FileConfig(),
                null,
                $siteContext instanceof SiteContextInterface ? $siteContext : null,
            );
        });

        $container->singleton(CacheStoreInterface::class, static function (ContainerInterface $c): CacheStoreInterface {
            $config = $c->get(ConfigInterface::class);
            $rawDriver = $config instanceof ConfigInterface
                ? $config->getString(ConfigKey::CACHE_DRIVER, CacheDriver::REDIS->value)
                : CacheDriver::REDIS->value;
            $driver = CacheDriver::tryFrom($rawDriver) ?? CacheDriver::REDIS;
            $isTesting = $config instanceof ConfigInterface && $config->environment() === Environment::TESTING;

            $store = ($driver === CacheDriver::FILE || (!$isTesting && !class_exists(\Redis::class)))
                ? $c->get(FileCache::class)
                : $c->get(RedisCache::class);

            return $store instanceof CacheStoreInterface ? $store : new FileCache();
        });
        $container->singleton(CacheInterface::class, CacheStoreInterface::class);

        $container->singleton(SessionManager::class);
        $container->singleton(SessionInterface::class, SessionManager::class);

        $container->singleton(CsrfGuard::class);
        $container->singleton(CsrfGuardInterface::class, CsrfGuard::class);

        $container->singleton(CspNonce::class);
        $container->singleton(CspNonceInterface::class, CspNonce::class);

        $container->singleton(RateLimiter::class);
        $container->singleton(RateLimiterInterface::class, RateLimiter::class);

        $container->singleton(ProofOfWorkGuard::class);
        $container->singleton(ProofOfWorkInterface::class, ProofOfWorkGuard::class);

        $container->singleton(AuditLogger::class);
        $container->singleton(AuditLoggerInterface::class, AuditLogger::class);

        $container->singleton(RememberMeService::class);
        $container->singleton(AuthService::class);
        $container->singleton(AuthServiceInterface::class, AuthService::class);

        $container->singleton(Authorizer::class);
        $container->singleton(AuthorizerInterface::class, Authorizer::class);

        $container->singleton(PasswordResetService::class);
        $container->singleton(EmailVerificationService::class);
        $container->singleton(UserService::class);
        $container->singleton(\App\Services\Admin\PermissionCatalogService::class);
        $container->singleton(\App\Services\Admin\AdminRoleManagementService::class);
        $container->singleton(\App\Services\Admin\AdminUserManagementService::class);
        $container->singleton(AdminDashboardService::class);
        $container->singleton(AdminAccessService::class);
        $container->singleton(AdminAuthService::class);
        $container->singleton(InstallService::class);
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
            if ($twig instanceof TwigRenderer && $container->has(CspNonceInterface::class)) {
                $cspNonce = $container->get(CspNonceInterface::class);
                if ($cspNonce instanceof CspNonceInterface) {
                    $twig->setCspNonceProvider(static fn(): string => $cspNonce->get());
                }
            }
            if ($twig instanceof TwigRenderer && $container->has(SessionInterface::class)) {
                $session = $container->get(SessionInterface::class);
                if ($session instanceof SessionInterface) {
                    $twig->setFlashProvider(static fn(): ?array => $session->pullFlash());
                }
            }
        }
    }
}
