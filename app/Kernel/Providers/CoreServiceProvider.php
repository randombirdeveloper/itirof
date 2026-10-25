<?php

declare(strict_types=1);

namespace App\Kernel\Providers;

use App\Config\ConfigRepository;
use App\Config\EnvironmentLoader;
use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Console\ConsoleKernel;
use App\Contracts\ConfigInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\FileLoaderInterface;
use App\Contracts\LoggerFactoryInterface;
use App\Contracts\ServiceProviderInterface;
use App\Contracts\SiteContextInterface;
use App\Enums\Environment;
use App\Enums\LogChannel;
use App\Kernel\ErrorHandler;
use App\Logging\LoggerFactory;
use App\Support\SiteContext;
use Psr\Log\LoggerInterface;

final class CoreServiceProvider implements ServiceProviderInterface
{
    public function register(ContainerInterface $container): void
    {
        $container->singleton(FileConfig::class, static fn(): FileConfig => new FileConfig());
        $container->singleton(SiteContext::class, static fn(): SiteContext => new SiteContext());
        $container->singleton(SiteContextInterface::class, SiteContext::class);

        $container->singleton(FileLoaderInterface::class, static function (ContainerInterface $c): FileLoader {
            $fileConfig = $c->get(FileConfig::class);

            return new FileLoader($fileConfig instanceof FileConfig ? $fileConfig : new FileConfig());
        });
        $container->singleton(FileLoader::class, FileLoaderInterface::class);

        $container->singleton(EnvironmentLoader::class, static function (ContainerInterface $c): EnvironmentLoader {
            $fileConfig = $c->get(FileConfig::class);
            $fileLoader = $c->get(FileLoaderInterface::class);

            return new EnvironmentLoader(
                $fileConfig instanceof FileConfig ? $fileConfig : new FileConfig(),
                $fileLoader instanceof FileLoaderInterface ? $fileLoader : new FileLoader(),
            );
        });

        $container->singleton(ConfigInterface::class, static function (ContainerInterface $c): ConfigRepository {
            $fileConfig = $c->get(FileConfig::class);
            $fileLoader = $c->get(FileLoaderInterface::class);

            return new ConfigRepository(
                [],
                $fileConfig instanceof FileConfig ? $fileConfig : new FileConfig(),
                $fileLoader instanceof FileLoaderInterface ? $fileLoader : new FileLoader(),
            );
        });
        $container->singleton(ConfigRepository::class, ConfigInterface::class);

        $container->singleton(LoggerFactoryInterface::class, static function (ContainerInterface $c): LoggerFactory {
            $fileConfig = $c->get(FileConfig::class);
            $fileLoader = $c->get(FileLoaderInterface::class);
            $config = $c->get(ConfigInterface::class);
            $persist = !$config instanceof ConfigInterface || $config->environment() !== Environment::TESTING;

            return new LoggerFactory(
                $fileConfig instanceof FileConfig ? $fileConfig : new FileConfig(),
                $fileLoader instanceof FileLoaderInterface ? $fileLoader : new FileLoader(),
                $persist,
            );
        });
        $container->singleton(LoggerFactory::class, LoggerFactoryInterface::class);

        $container->singleton(LoggerInterface::class, static function (ContainerInterface $c): LoggerInterface {
            $factory = $c->get(LoggerFactoryInterface::class);
            if ($factory instanceof LoggerFactoryInterface) {
                return $factory->channel(LogChannel::APP);
            }

            return (new LoggerFactory(persistToFile: false))->channel(LogChannel::APP);
        });

        $container->singleton(ErrorHandler::class);
        $container->singleton(ErrorHandlerInterface::class, ErrorHandler::class);
        $container->singleton(ConsoleKernel::class);
    }

    public function boot(ContainerInterface $container): void
    {
        $config = $container->get(ConfigInterface::class);
        if ($config instanceof ConfigRepository) {
            $config->assertProductionSecrets();
        }
    }
}
