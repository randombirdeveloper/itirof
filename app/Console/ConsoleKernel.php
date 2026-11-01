<?php

declare(strict_types=1);

namespace App\Console;

use App\Cache\CacheOptimizer;
use App\Cache\FileCache;
use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Console\Commands\AssetsPublishCommand;
use App\Console\Commands\CacheClearCommand;
use App\Console\Commands\ExtensionLifecycleCommand;
use App\Console\Commands\MakeScaffoldCommand;
use App\Console\Commands\MigrateCommand;
use App\Console\Commands\MigrateRollbackCommand;
use App\Console\Commands\OptimizeCommand;
use App\Console\Commands\QueueCommand;
use App\Console\Commands\RouteListCommand;
use App\Console\Commands\ScheduleRunCommand;
use App\Console\Commands\SeedCommand;
use App\Contracts\CacheStoreInterface;
use App\Contracts\CacheWarmerInterface;
use App\Contracts\CommandInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\FileLoaderInterface;
use App\Contracts\QueueInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SchedulerInterface;
use App\Contracts\TranslatorInterface;
use App\Database\MigrationRunner;
use App\Database\SeederRunner;
use App\Enums\CommandName;
use App\Enums\LangKey;
use App\Enums\TranslationParam;
use App\Extensions\ExtensionManager;
use App\I18n\Translator;
use App\Kernel\Container;
use App\Queue\DatabaseQueue;
use App\Queue\QueueWorker;
use App\Scheduling\Scheduler;
use Throwable;

final class ConsoleKernel
{
    private array $commands = [];

    public function __construct(
        private readonly ContainerInterface $container = new Container(),
        private readonly TranslatorInterface $translator = new Translator(),
        private readonly ?ErrorHandlerInterface $errorHandler = null,
    ) {
        $this->registerDefaultCommands();
    }

    public function register(CommandInterface $command): void
    {
        $this->commands[$command->name()->value] = $command;
    }

    public function handle(array $argv): array
    {
        $name = is_string($argv[1] ?? null) ? trim($argv[1]) : '';
        $args = array_slice($argv, 2);

        $command = $this->commands[$name] ?? null;
        if (!$command instanceof CommandInterface) {
            return [
                'exitCode' => 1,
                'output' => $this->translator->get(LangKey::CLI_UNKNOWN_COMMAND, [
                    TranslationParam::COMMAND->value => $name !== '' ? $name : 'none',
                ]),
            ];
        }

        try {
            $output = $command->execute(array_values($args));

            return [
                'exitCode' => 0,
                'output' => $output,
            ];
        } catch (Throwable $exception) {
            $handler = $this->errorHandler ?? $this->getService(ErrorHandlerInterface::class);
            if ($handler instanceof ErrorHandlerInterface) {
                $handler->report($exception, 'cli');
                $langKey = $handler->resolveLangKey($exception);
            } else {
                $langKey = null;
            }

            return [
                'exitCode' => 1,
                'output' => $exception->getMessage() !== '' ? $exception->getMessage() : ($langKey->value ?? ''),
            ];
        }
    }

    private function registerDefaultCommands(): void
    {
        $fc = $this->getService(FileConfig::class);
        $fileConfig = $fc instanceof FileConfig ? $fc : new FileConfig();

        $fl = $this->getService(FileLoaderInterface::class);
        $fileLoader = $fl instanceof FileLoaderInterface ? $fl : new FileLoader($fileConfig);

        $mr = $this->getService(MigrationRunner::class);
        $migRunner = $mr instanceof MigrationRunner ? $mr : null;

        $sr = $this->getService(SeederRunner::class);
        $seederRunner = $sr instanceof SeederRunner ? $sr : new SeederRunner($this->container, $fileConfig, $fileLoader);

        $cs = $this->getService(CacheStoreInterface::class);
        $cache = $cs instanceof CacheStoreInterface ? $cs : new FileCache($fileConfig);

        $rt = $this->getService(RouterInterface::class);
        $router = $rt instanceof RouterInterface ? $rt : new \App\Http\Routing\Router();

        $em = $this->getService(ExtensionManager::class);
        $extensions = $em instanceof ExtensionManager ? $em : new ExtensionManager();

        $this->register(new MigrateCommand($migRunner, $fileConfig, $this->translator));
        $this->register(new MigrateRollbackCommand($migRunner, $fileConfig, $this->translator));
        $this->register(new SeedCommand($seederRunner, $fileConfig, $this->translator, $cache));
        $this->register(new CacheClearCommand($cache, $this->translator, $fileConfig));
        $this->register(new RouteListCommand($router, $this->translator));
        $this->register(new AssetsPublishCommand($fileConfig, $fileLoader, $this->translator));

        foreach ([
            CommandName::EXTENSION_INSTALL,
            CommandName::EXTENSION_ATTACH,
            CommandName::EXTENSION_DETACH,
            CommandName::EXTENSION_UNINSTALL,
        ] as $extCmd) {
            $this->register(new ExtensionLifecycleCommand($extCmd, $extensions, $this->translator));
        }

        foreach ([
            CommandName::MAKE_ENTITY,
            CommandName::MAKE_SERVICE,
            CommandName::MAKE_EXTENSION,
        ] as $makeCmd) {
            $this->register(new MakeScaffoldCommand($makeCmd, $fileConfig, $fileLoader, $this->translator));
        }

        $qu = $this->getService(QueueInterface::class);
        $queue = $qu instanceof QueueInterface ? $qu : new DatabaseQueue();

        $wk = $this->getService(QueueWorker::class);
        $worker = $wk instanceof QueueWorker ? $wk : new QueueWorker($queue);

        foreach ([
            CommandName::QUEUE_WORK,
            CommandName::QUEUE_RETRY,
            CommandName::QUEUE_FAILED,
            CommandName::QUEUE_PRUNE,
        ] as $queueCmd) {
            $this->register(new QueueCommand($queueCmd, $queue, $worker, $this->translator));
        }

        $sc = $this->getService(SchedulerInterface::class);
        $scheduler = $sc instanceof SchedulerInterface ? $sc : new Scheduler($this->container);
        $this->register(new ScheduleRunCommand($scheduler, $this->translator));

        $cw = $this->getService(CacheWarmerInterface::class);
        $optimizer = $cw instanceof CacheWarmerInterface ? $cw : new CacheOptimizer($fileConfig, $fileLoader);
        foreach ([
            CommandName::OPTIMIZE,
            CommandName::CACHE_WARMUP,
            CommandName::OPTIMIZE_CLEAR,
        ] as $optCmd) {
            $this->register(new OptimizeCommand($optCmd, $optimizer, $this->translator));
        }
    }

    private function getService(string $id): mixed
    {
        return $this->container->has($id) ? $this->container->get($id) : null;
    }
}
