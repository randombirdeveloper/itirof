<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Attributes\Table;
use App\Config\FileConfig;
use App\Entities\BaseEntity;
use App\Enums\TableName;
use App\Repositories\BaseRepository;
use BackedEnum;
use Extensions\Confession\Enums\ConfessionTable;
use Extensions\Example\Enums\ExampleTable;
use Extensions\Menu\Enums\MenuTable;
use Extensions\Pagebuilder\Enums\PagebuilderTable;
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

        $isolatedDirs = [
            $root . '/app',
            $root . '/database',
            $root . '/resources',
            $root . '/themes/default',
        ];
        $forbiddenPattern = '/\bExtensions\\\\(?:Confession|Menu|Pagebuilder|Example)\b|\bconfession\b|\bpagebuilder\b|\bConfessionActions\b|\bLayoutDnd\b|\bStoryCarousel\b|\bFaqAccordion\b|\bcase\s+EXT_|\'ext\.(?:confession|menu|pagebuilder|example)\b|menu\.render|component\.data|\.story-|\.composer-|\.kvkk-|\.appeal-|\b5651\b|\bkvkk\b/i';

        foreach ($isolatedDirs as $dir) {
            foreach ($this->filesInDirectory($dir) as $file) {
                if (!is_string($file)) {
                    continue;
                }
                $content = (string) file_get_contents($file);
                self::assertDoesNotMatchRegularExpression(
                    $forbiddenPattern,
                    $content,
                    'Core/default-theme isolation violation in ' . $file,
                );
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
            '/->table\s*\(/',
            '/\bnew\s+QueryBuilder\b/',
            '/->connection->select\s*\(/',
            '/->connection->execute\s*\(/',
            '/SELECT\s+.+\s+FROM\s+/i',
            '/INSERT\s+INTO\s+/i',
            '/UPDATE\s+\w+\s+SET\s+/i',
            '/DELETE\s+FROM\s+/i',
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
                    self::assertDoesNotMatchRegularExpression(
                        $pattern,
                        $code,
                        'Raw SQL or direct QueryBuilder usage outside Database engine in ' . $file,
                    );
                }
            }
        }
    }

    public function test_every_table_enum_case_has_matching_entity_and_repository(): void
    {
        $root = FileConfig::rootPath();
        $entityDirs = array_merge(
            [$root . '/app/Entities'],
            glob($root . '/extensions/*/src/Entities') ?: [],
        );
        $repoDirs = array_merge(
            [$root . '/app/Repositories'],
            glob($root . '/extensions/*/src/Repositories') ?: [],
        );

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
                $method = $reflection->getMethod('entityClass');
                $entityClass = $method->invoke($instance);
                self::assertIsString($entityClass);
                $entityToRepo[$entityClass] = $className;
            }
        }

        $tableEnums = [
            TableName::class,
            ExampleTable::class,
            MenuTable::class,
            PagebuilderTable::class,
            ConfessionTable::class,
        ];

        foreach ($tableEnums as $enumClass) {
            foreach ($enumClass::cases() as $case) {
                self::assertInstanceOf(BackedEnum::class, $case);
                $tableName = (string) $case->value;
                self::assertArrayHasKey($tableName, $tableToEntity, 'Missing BaseEntity for table: ' . $tableName);
                $entityClass = $tableToEntity[$tableName];
                self::assertArrayHasKey($entityClass, $entityToRepo, 'Missing BaseRepository for entity: ' . $entityClass);
            }
        }
    }

    public function test_services_do_not_import_connection_or_call_entity_static_persistence(): void
    {
        $root = FileConfig::rootPath();
        $serviceDirs = array_merge(
            [$root . '/app/Services'],
            glob($root . '/extensions/*/src/Services') ?: [],
        );

        $forbiddenInServices = [
            '/\bConnectionInterface\b/',
            '/::(?:where|count|find|findBy|query|all)\s*\(/',
            '/->save\s*\(\s*\)/',
            '/->update\s*\(/',
        ];

        foreach ($serviceDirs as $dir) {
            foreach ($this->filesInDirectory($dir, '.php') as $file) {
                if (!is_string($file)) {
                    continue;
                }
                $code = (string) file_get_contents($file);
                foreach ($forbiddenInServices as $pattern) {
                    self::assertDoesNotMatchRegularExpression(
                        $pattern,
                        $code,
                        'Direct ConnectionInterface or Entity persistence call in service: ' . $file,
                    );
                }
            }
        }
    }

    public function test_cross_extension_decoupling_repository_limits_and_enum_labels(): void
    {
        $root = FileConfig::rootPath();
        foreach (glob($root . '/extensions/*', GLOB_ONLYDIR) ?: [] as $extDir) {
            $extNs = ucfirst(basename($extDir));
            foreach ($this->filesInDirectory($extDir, '.php') as $file) {
                if (!is_string($file)) {
                    continue;
                }
                $code = (string) file_get_contents($file);
                self::assertDoesNotMatchRegularExpression(
                    '/\bExtensions\\\\(?!' . $extNs . '\b)\w+\\\\(?:Repositories|Entities)\\\\/',
                    $code,
                    'Cross-extension Repository/Entity coupling in ' . $file,
                );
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

        $enumFiles = array_merge(
            glob($root . '/app/Enums/*.php') ?: [],
            glob($root . '/extensions/*/src/Enums/*.php') ?: [],
        );
        foreach ($enumFiles as $enumFile) {
            self::assertStringContainsString('public function label(): string', (string) file_get_contents($enumFile), $enumFile);
        }
    }

    private function classNameFromFile(string $file): ?string
    {
        $code = (string) file_get_contents($file);
        if (!preg_match('/namespace\s+([^;]+);/', $code, $nsMatch)) {
            return null;
        }
        if (!preg_match('/\bclass\s+(\w+)/', $code, $classMatch)) {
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
            if (!$item instanceof SplFileInfo || !$item->isFile()) {
                continue;
            }
            $path = $item->getPathname();
            if ($extension === '' || str_ends_with($path, $extension)) {
                $result[] = $path;
            }
        }
        sort($result);

        return $result;
    }
}
