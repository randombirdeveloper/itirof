<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Attributes\Fillable;
use App\Attributes\Hidden;
use App\Attributes\Table;
use App\Config\FileConfig;
use App\Entities\BaseEntity;
use App\Enums\ConfigKey;
use App\Enums\TableName;
use App\Exceptions\FrameworkException;
use App\Repositories\BaseRepository;
use BackedEnum;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use SplFileInfo;

final class IsolationAndOrmArchitectureTest extends TestCase
{
    public function test_core_and_default_theme_remain_strictly_isolated_from_extensions(): void
    {
        $root = FileConfig::rootPath();
        $composer = json_decode((string) file_get_contents($root . '/composer.json'), true);
        self::assertIsArray($composer);

        foreach (['autoload', 'autoload-dev'] as $section) {
            $sectionData = $composer[$section] ?? null;
            self::assertIsArray($sectionData);
            $psr4 = $sectionData['psr-4'] ?? [];
            self::assertIsArray($psr4);
            foreach ($psr4 as $namespace => $path) {
                self::assertIsString($namespace);
                self::assertIsString($path);
                self::assertStringStartsNotWith('Extensions\\', $namespace);
                self::assertStringStartsNotWith('extensions/', $path);
            }
        }

        $isolatedDirs = [$root . '/app', $root . '/database', $root . '/resources', $root . '/themes/default'];
        $forbiddenPattern = '/\bExtensions\\\\(?:Confession|Menu|Pagebuilder|Example)\b|\bconfession\b|\bpagebuilder\b|\bConfessionActions\b|\bLayoutDnd\b|\bStoryCarousel\b|\bFaqAccordion\b|\bcase\s+EXT_|\'ext\.(?:confession|menu|pagebuilder|example)\b|menu\.render|component\.data|\.story-|\.composer-|\.kvkk-|\.appeal-|\b5651\b|\bkvkk\b/i';

        foreach ($isolatedDirs as $dir) {
            foreach ($this->filesInDirectory($dir) as $file) {
                if (!is_string($file)) {
                    continue;
                }
                self::assertDoesNotMatchRegularExpression($forbiddenPattern, (string) file_get_contents($file), 'Core/default-theme isolation violation in ' . $file);
            }
        }
    }

    public function test_no_raw_sql_or_direct_query_builder_outside_database_engine(): void
    {
        $root = FileConfig::rootPath();
        $allowedEngineFiles = [
            $root . '/app/Database/ConnectionManager.php',
            $root . '/app/Database/QueryBuilder.php',
            $root . '/app/Database/SchemaBuilder.php',
            $root . '/app/Database/TableBlueprint.php',
        ];
        self::assertDoesNotMatchRegularExpression(
            '/SELECT\s+.+\s+FROM\s+|INSERT\s+INTO\s+|UPDATE\s+\w+\s+SET\s+|DELETE\s+FROM\s+/i',
            (string) file_get_contents($root . '/app/Database/SchemaBuilder.php'),
        );
        $entityQueryFile = $root . '/app/Entities/EntityQuery.php';
        $architectureDir = $root . '/tests/Architecture/';
        $sqlAndBuilderPatterns = [
            '/->table\s*\(/', '/\bnew\s+QueryBuilder\b/', '/->connection->select\s*\(/', '/->connection->execute\s*\(/',
            '/SELECT\s+.+\s+FROM\s+/i', '/INSERT\s+INTO\s+/i', '/UPDATE\s+\w+\s+SET\s+/i', '/DELETE\s+FROM\s+/i',
            '/(?:CREATE|ALTER|DROP|TRUNCATE)\s+TABLE\s+/i',
        ];

        foreach (['app', 'database', 'extensions', 'tests'] as $dir) {
            foreach ($this->filesInDirectory($root . '/' . $dir, '.php') as $file) {
                if (!is_string($file) || in_array($file, $allowedEngineFiles, true) || str_starts_with($file, $architectureDir)) {
                    continue;
                }
                $code = (string) file_get_contents($file);
                foreach ($sqlAndBuilderPatterns as $pattern) {
                    if ($file === $entityQueryFile && $pattern === '/->table\s*\(/') {
                        continue;
                    }
                    self::assertDoesNotMatchRegularExpression($pattern, $code, 'Raw SQL or direct QueryBuilder usage outside Database engine in ' . $file);
                }
            }
        }
    }

    public function test_every_table_enum_case_has_matching_entity_and_repository(): void
    {
        $root = FileConfig::rootPath();
        $entityDirs = array_merge([$root . '/app/Entities'], glob($root . '/extensions/*/src/Entities') ?: []);
        $repoDirs = array_merge([$root . '/app/Repositories'], glob($root . '/extensions/*/src/Repositories') ?: []);

        $tableToEntity = [];
        foreach ($entityDirs as $dir) {
            foreach ($this->filesInDirectory($dir, '.php') as $file) {
                if (!is_string($file)) {
                    continue;
                }
                $className = $this->classNameFromFile($file);
                if ($className === null || !class_exists($className) || !is_subclass_of($className, BaseEntity::class)) {
                    continue;
                }
                $reflection = new ReflectionClass($className);
                if ($reflection->isAbstract()) {
                    continue;
                }
                $attrs = $reflection->getAttributes(Table::class);
                self::assertNotEmpty($attrs, 'Missing #[Table] attribute on ' . $className);
                self::assertNotEmpty($reflection->getAttributes(Fillable::class), 'Missing #[Fillable] attribute on ' . $className);
                self::assertNotEmpty($reflection->getAttributes(Hidden::class), 'Missing #[Hidden] attribute on ' . $className);
                $tableAttr = $attrs[0]->newInstance();
                $tableToEntity[$tableAttr->name] = $className;
            }
        }

        $entityToRepo = [];
        foreach ($repoDirs as $dir) {
            foreach ($this->filesInDirectory($dir, '.php') as $file) {
                if (!is_string($file)) {
                    continue;
                }
                $className = $this->classNameFromFile($file);
                if ($className === null || !class_exists($className) || !is_subclass_of($className, BaseRepository::class)) {
                    continue;
                }
                $reflection = new ReflectionClass($className);
                if ($reflection->isAbstract()) {
                    continue;
                }
                $instance = $reflection->newInstanceWithoutConstructor();
                $entityClass = $reflection->getMethod('entityClass')->invoke($instance);
                self::assertIsString($entityClass);
                $entityToRepo[$entityClass] = $className;
            }
        }

        $tableEnums = [TableName::class];
        foreach (glob($root . '/extensions/*/src/Enums/*Table.php') ?: [] as $enumFile) {
            $enumClass = $this->classNameFromFile($enumFile);
            if ($enumClass !== null && enum_exists($enumClass)) {
                $tableEnums[] = $enumClass;
            }
        }
        foreach ($tableEnums as $enumClass) {
            foreach ($enumClass::cases() as $case) {
                self::assertInstanceOf(BackedEnum::class, $case);
                $tableName = (string) $case->value;
                self::assertArrayHasKey($tableName, $tableToEntity, 'Missing BaseEntity for table: ' . $tableName);
                self::assertArrayHasKey($tableToEntity[$tableName], $entityToRepo, 'Missing BaseRepository for entity: ' . $tableToEntity[$tableName]);
            }
        }
    }

    public function test_services_do_not_import_connection_or_call_entity_static_persistence(): void
    {
        $root = FileConfig::rootPath();
        $serviceDirs = array_merge([$root . '/app/Services'], glob($root . '/extensions/*/src/Services') ?: []);
        $forbiddenInServices = ['/\bConnectionInterface\b/', '/::(?:where|count|find|findBy|query|all)\s*\(/', '/->save\s*\(\s*\)/', '/->update\s*\(/'];

        foreach ($serviceDirs as $dir) {
            foreach ($this->filesInDirectory($dir, '.php') as $file) {
                if (!is_string($file)) {
                    continue;
                }
                $code = (string) file_get_contents($file);
                foreach ($forbiddenInServices as $pattern) {
                    self::assertDoesNotMatchRegularExpression($pattern, $code, 'Direct ConnectionInterface or Entity persistence call in service: ' . $file);
                }
            }
        }
    }

    public function test_cross_extension_decoupling_repository_limits_and_enum_labels(): void
    {
        $root = FileConfig::rootPath();
        foreach (glob($root . '/extensions/*', GLOB_ONLYDIR) ?: [] as $extDir) {
            $extNs = str_replace(' ', '', ucwords(str_replace('-', ' ', basename($extDir))));
            foreach ($this->filesInDirectory($extDir, '.php') as $file) {
                if (is_string($file)) {
                    self::assertDoesNotMatchRegularExpression(
                        '/\bExtensions\\\\(?!' . $extNs . '\b)\w+\\\\(?:Repositories|Entities)\\\\/',
                        (string) file_get_contents($file),
                        'Cross-extension Repository/Entity coupling in ' . $file,
                    );
                }
            }
        }

        $repoFiles = array_merge(
            $this->filesInDirectory($root . '/app/Repositories', '.php'),
            ...(array_map(fn(string $d): array => $this->filesInDirectory($d, '.php'), glob($root . '/extensions/*/src/Repositories') ?: [])),
        );
        foreach ($repoFiles as $repoFile) {
            if (is_string($repoFile)) {
                self::assertStringNotContainsString('->findAll()->slice(', (string) file_get_contents($repoFile), $repoFile);
            }
        }

        foreach (array_merge(glob($root . '/app/Enums/*.php') ?: [], glob($root . '/extensions/*/src/Enums/*.php') ?: []) as $enumFile) {
            self::assertStringContainsString('public function label(): string', (string) file_get_contents($enumFile), $enumFile);
        }

        $this->assertGlobalErrorHandlerAndZeroHardcodedUrlsAndDirs($root);
    }

    private function assertGlobalErrorHandlerAndZeroHardcodedUrlsAndDirs(string $root): void
    {
        self::assertSame(FileConfig::STORAGE_UPLOADS, FileConfig::UPLOAD_DIR);
        self::assertSame('admin', FileConfig::ADMIN_DIR);
        self::assertNotEmpty(FileConfig::SITE_URL);
        self::assertNotEmpty(FileConfig::ASSETS_URL);
        self::assertNotEmpty(FileConfig::UPLOADS_URL);
        self::assertSame('app.site_url', ConfigKey::SITE_URL->value);
        self::assertSame('app.assets_url', ConfigKey::ASSETS_URL->value);
        self::assertSame('app.uploads_url', ConfigKey::UPLOADS_URL->value);
        self::assertSame('app.upload_dir', ConfigKey::UPLOAD_DIR->value);
        self::assertSame('app.admin_dir', ConfigKey::ADMIN_DIR->value);
        self::assertSame('view.admin_theme', ConfigKey::VIEW_ADMIN_THEME->value);

        foreach ($this->filesInDirectory($root . '/app/Exceptions', '.php') as $exceptionFile) {
            if (!is_string($exceptionFile)) {
                continue;
            }
            $class = $this->classNameFromFile($exceptionFile);
            if ($class !== null && $class !== FrameworkException::class && class_exists($class)) {
                self::assertTrue(is_subclass_of($class, FrameworkException::class), $class . ' must extend FrameworkException');
            }
        }

        foreach ([$root . '/app/Middleware/ErrorHandlingMiddleware.php', $root . '/app/Kernel/Application.php', $root . '/app/Console/ConsoleKernel.php'] as $entryFile) {
            self::assertStringContainsString('ErrorHandlerInterface', (string) file_get_contents($entryFile), $entryFile);
        }

        $controllerDirs = array_merge([$root . '/app/Controllers'], glob($root . '/extensions/*/src/Controllers') ?: []);
        foreach ($controllerDirs as $ctrlDir) {
            foreach ($this->filesInDirectory($ctrlDir, '.php') as $ctrlFile) {
                if (is_string($ctrlFile)) {
                    $code = (string) file_get_contents($ctrlFile);
                    self::assertDoesNotMatchRegularExpression('/\bcatch\s*\(|\bnew\s+ErrorResponse\b/', $code, 'Controller must delegate errors to global error handler: ' . $ctrlFile);
                }
            }
        }

        $fileConfigPath = $root . '/app/Config/FileConfig.php';
        $scanDirs = array_merge([$root . '/app', $root . '/config'], glob($root . '/extensions/*/src') ?: []);
        foreach ($scanDirs as $scanDir) {
            foreach ($this->filesInDirectory($scanDir, '.php') as $phpFile) {
                if (!is_string($phpFile) || $phpFile === $fileConfigPath) {
                    continue;
                }
                $phpCode = (string) file_get_contents($phpFile);
                self::assertDoesNotMatchRegularExpression(
                    '/\'https?:\/\/localhost[^\']*\'|\'\/assets\/dist\b|\'storage\/uploads\'|\bcatch\s*\([^)]+\)\s*\{\s*\}/',
                    $phpCode,
                    'Hardcoded URL/dir literal or silent catch block in ' . $phpFile,
                );
                if (!str_contains($phpFile, '/Enums/')) {
                    self::assertDoesNotMatchRegularExpression('/\'fa-(?:solid|regular|brands)\s+[^\']+\'|(?<!=\s)\bnew\s+TwigRenderer\s*\(/', $phpCode, 'Hardcoded icon or inline renderer in ' . $phpFile);
                }
            }
        }
    }

    private function classNameFromFile(string $file): ?string
    {
        $code = (string) file_get_contents($file);
        if (!preg_match('/namespace\s+([^;]+);/', $code, $nsMatch) || !preg_match('/\bclass\s+(\w+)/', $code, $classMatch)) {
            return null;
        }

        return trim($nsMatch[1]) . '\\' . trim($classMatch[1]);
    }

    private function filesInDirectory(string $directory, string $extension = ''): array
    {
        if (!is_dir($directory)) {
            return [];
        }
        $result = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
        foreach ($iterator as $item) {
            if ($item instanceof SplFileInfo && $item->isFile()) {
                $path = $item->getPathname();
                if ($extension === '' || str_ends_with($path, $extension)) {
                    $result[] = $path;
                }
            }
        }
        sort($result);

        return $result;
    }
}
