<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\CommandInterface;
use App\Contracts\FileLoaderInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\CommandName;
use App\Enums\LangKey;
use App\Enums\TranslationParam;
use App\Exceptions\ValidationException;
use App\I18n\Translator;

final readonly class MakeScaffoldCommand implements CommandInterface
{
    public function __construct(
        private CommandName $commandName = CommandName::MAKE_ENTITY,
        private FileConfig $fileConfig = new FileConfig(),
        private FileLoaderInterface $fileLoader = new FileLoader(),
        private TranslatorInterface $translator = new Translator(),
    ) {}

    public function name(): CommandName
    {
        return $this->commandName;
    }

    public function execute(array $arguments = []): string
    {
        $rawName = is_string($arguments[0] ?? null) ? trim($arguments[0]) : '';
        if (preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $rawName) !== 1) {
            throw new ValidationException(['name' => [LangKey::VALIDATION_REQUIRED->value]]);
        }

        match ($this->commandName) {
            CommandName::MAKE_ENTITY => $this->makeEntity($rawName),
            CommandName::MAKE_SERVICE => $this->makeService($rawName),
            CommandName::MAKE_EXTENSION => $this->makeExtension(strtolower($rawName)),
            default => throw new ValidationException(['command' => [LangKey::CLI_UNKNOWN_COMMAND->value]]),
        };

        return $this->translator->get(LangKey::CLI_MAKE_DONE, [
            TranslationParam::NAME->value => $rawName,
        ]);
    }

    private function makeEntity(string $className): void
    {
        $path = $this->fileConfig->path(FileConfig::APP, 'Entities/' . $className . '.php');
        $code = <<<PHP
            <?php

            declare(strict_types=1);

            namespace App\Entities;

            use App\Attributes\Fillable;
            use App\Attributes\Table;
            use App\Enums\TableName;
            use App\Enums\UserColumn;

            #[Table(TableName::USERS)]
            #[Fillable(UserColumn::NAME)]
            final class {$className} extends BaseEntity {}

            PHP;

        $this->fileLoader->writeFile($path, $code);
    }

    private function makeService(string $className): void
    {
        $path = $this->fileConfig->path(FileConfig::APP, 'Services/' . $className . '.php');
        $code = <<<PHP
            <?php

            declare(strict_types=1);

            namespace App\Services;

            final readonly class {$className}
            {
                public function isReady(): bool
                {
                    return true;
                }
            }

            PHP;

        $this->fileLoader->writeFile($path, $code);
    }

    private function makeExtension(string $slug): void
    {
        $studly = str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $slug)));
        $manifestPath = $this->fileConfig->path(FileConfig::EXTENSIONS, $slug . '/extension.json');
        $providerPath = $this->fileConfig->path(FileConfig::EXTENSIONS, $slug . '/src/' . $studly . 'Provider.php');

        $manifest = json_encode([
            'name' => 'vendor/' . $slug,
            'version' => '1.0.0',
            'description_key' => 'ext.' . $slug . '.title',
            'type' => 'extension',
            'namespace' => 'Extensions\\' . $studly,
            'provider' => 'Extensions\\' . $studly . '\\' . $studly . 'Provider',
            'requires' => ['php' => '^8.4', 'core' => '^1.0'],
            'dependencies' => new \stdClass(),
            'permissions' => [],
            'hooks' => ['actions' => new \stdClass(), 'filters' => new \stdClass()],
            'migrations' => 'database/migrations',
            'middleware' => [],
            'assets' => ['css' => [], 'js' => []],
            'translations' => 'resources/lang',
            'views' => 'resources/views',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

        $providerCode = <<<PHP
            <?php

            declare(strict_types=1);

            namespace Extensions\\{$studly};

            use App\Contracts\ContainerInterface;
            use App\Contracts\ExtensionProviderInterface;
            use App\Contracts\HookDispatcherInterface;

            final class {$studly}Provider implements ExtensionProviderInterface
            {
                public function register(ContainerInterface \$container): void {}

                public function boot(ContainerInterface \$container, HookDispatcherInterface \$hooks): void {}

                public function detach(ContainerInterface \$container, HookDispatcherInterface \$hooks): void {}
            }

            PHP;

        $this->fileLoader->writeFile($manifestPath, $manifest);
        $this->fileLoader->writeFile($providerPath, $providerCode);
    }
}
