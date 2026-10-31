<?php

declare(strict_types=1);

namespace App\Database;

use App\Attributes\Fillable;
use App\Attributes\Table;
use App\Config\FileConfig;
use App\Contracts\ErrorHandlerInterface;
use App\Entities\BaseEntity;
use App\Enums\EntityMetadataColumn;
use App\Extensions\ExtensionRegistrar;
use ReflectionClass;
use Throwable;

final readonly class EntitySchemaSynchronizer
{
    public function __construct(
        private SchemaBuilder $schema = new SchemaBuilder(),
        private MigrationRunner $migrationRunner = new MigrationRunner(),
        private FileConfig $fileConfig = new FileConfig(),
        private ExtensionRegistrar $registrar = new ExtensionRegistrar(),
        private ?ErrorHandlerInterface $errorHandler = null,
    ) {}

    public function discoverCoreEntities(): array
    {
        $dir = $this->fileConfig->path(FileConfig::APP, 'Entities');

        return $this->scanEntitiesInDirectory($dir, 'App\\Entities\\', 'core');
    }

    public function discoverExtensionEntities(string $slug, array $manifest): array
    {
        $namespace = is_string($manifest['namespace'] ?? null) ? trim($manifest['namespace'], '\\') : '';
        if ($namespace === '') {
            return [];
        }

        $this->registrar->registerAutoloader($slug, $namespace);
        $dir = $this->fileConfig->path(FileConfig::EXTENSIONS, $slug . '/src/Entities');

        return $this->scanEntitiesInDirectory($dir, $namespace . '\\Entities\\', $slug);
    }

    public function discoverAllEntities(array $manifests): array
    {
        $entities = $this->discoverCoreEntities();
        foreach ($manifests as $slug => $manifest) {
            if (is_string($slug) && is_array($manifest)) {
                $entities = array_merge($entities, $this->discoverExtensionEntities($slug, $manifest));
            }
        }

        return $entities;
    }

    public function synchronizeCore(): array
    {
        $this->migrationRunner->migrate($this->fileConfig->path(FileConfig::MIGRATIONS));
        SchemaBuilder::clearTableCache();

        $tables = [];
        foreach ($this->discoverCoreEntities() as $meta) {
            $table = is_array($meta) ? $this->ensureEntityTable($meta) : '';
            if ($table !== '') {
                $tables[] = $table;
            }
        }

        return $tables;
    }

    public function synchronizeExtension(string $slug, array $manifest): array
    {
        SchemaBuilder::clearTableCache();
        $tables = [];
        foreach ($this->discoverExtensionEntities($slug, $manifest) as $meta) {
            $table = is_array($meta) ? $this->ensureEntityTable($meta) : '';
            if ($table !== '') {
                $tables[] = $table;
            }
        }

        return $tables;
    }

    public function ensureEntityTable(array $entityMeta): string
    {
        $tableName = is_string($entityMeta['table'] ?? null) ? trim($entityMeta['table']) : '';
        if ($tableName === '') {
            return '';
        }

        if ($this->schema->hasTable($tableName)) {
            return $tableName;
        }

        $columns = is_array($entityMeta['columns'] ?? null) ? $entityMeta['columns'] : [];
        $timestamps = (bool) ($entityMeta['timestamps'] ?? false);
        $softDeletes = (bool) ($entityMeta['soft_deletes'] ?? false);
        $optimisticLock = (bool) ($entityMeta['optimistic_lock'] ?? false);

        $this->schema->create($tableName, function (TableBlueprint $blueprint) use ($columns, $timestamps, $softDeletes, $optimisticLock): void {
            $blueprint->id(EntityMetadataColumn::ID);
            foreach ($columns as $col) {
                if (is_string($col) && !$this->isMetadataColumn($col)) {
                    $this->applyColumnBlueprint($blueprint, $col);
                }
            }
            if ($optimisticLock) {
                $blueprint->optimisticLock();
            }
            if ($timestamps) {
                $blueprint->timestamps();
            }
            if ($softDeletes) {
                $blueprint->softDeletes();
            }
        });

        SchemaBuilder::clearTableCache();

        return $tableName;
    }

    private function scanEntitiesInDirectory(string $directory, string $namespacePrefix, string $scope): array
    {
        if (!is_dir($directory)) {
            return [];
        }

        $files = glob($directory . '/*.php');
        if (!is_array($files)) {
            return [];
        }
        sort($files);

        $discovered = [];
        foreach ($files as $file) {
            $shortName = basename($file, '.php');
            $className = $namespacePrefix . $shortName;
            if (!class_exists($className) || !is_subclass_of($className, BaseEntity::class)) {
                continue;
            }

            $reflection = new ReflectionClass($className);
            if ($reflection->isAbstract()) {
                continue;
            }

            $tableAttrs = $reflection->getAttributes(Table::class);
            if ($tableAttrs === []) {
                continue;
            }

            $tableInstance = $tableAttrs[0]->newInstance();
            $fillableAttrs = $reflection->getAttributes(Fillable::class);
            $columns = $fillableAttrs !== [] ? $fillableAttrs[0]->newInstance()->columns : [];

            $discovered[] = [
                'entity_class' => $className,
                'short_name' => $shortName,
                'table' => $tableInstance->name,
                'columns' => $columns,
                'column_count' => count($columns),
                'timestamps' => (bool) $reflection->getMethod('usesTimestamps')->invoke(null),
                'soft_deletes' => (bool) $reflection->getMethod('usesSoftDeletes')->invoke(null),
                'optimistic_lock' => (bool) $reflection->getMethod('usesOptimisticLock')->invoke(null),
                'scope' => $scope,
                'exists' => $this->safeHasTable($tableInstance->name),
            ];
        }

        return $discovered;
    }

    private function safeHasTable(string $tableName): bool
    {
        try {
            return $this->schema->hasTable($tableName);
        } catch (Throwable $exception) {
            $this->errorHandler?->report($exception);

            return false;
        }
    }

    private function isMetadataColumn(string $column): bool
    {
        return in_array($column, [
            EntityMetadataColumn::ID->value,
            EntityMetadataColumn::CREATED_AT->value,
            EntityMetadataColumn::UPDATED_AT->value,
            EntityMetadataColumn::DELETED_AT->value,
            EntityMetadataColumn::VERSION->value,
        ], true);
    }

    private function applyColumnBlueprint(TableBlueprint $blueprint, string $column): void
    {
        if (str_ends_with($column, '_id')) {
            $blueprint->nullableInt($column);

            return;
        }
        if (preg_match('/(?:_count|_order|_limit|_seconds|_port|_attempts|_points|_score|_streak|_level|_size|_width|_height|^sort_order$|^priority$|^attempts$|^max_attempts$|^votes_|^hit_count$)/', $column) === 1) {
            $blueprint->int($column, 0);

            return;
        }
        if (preg_match('/^(?:is_|has_|allow_|require_|hide_|enabled$|active$|pinned$|anonymous$|resolved$)/', $column) === 1) {
            $blueprint->boolean($column, false);

            return;
        }
        if (preg_match('/(?:_json$|body|content|description|message|answer|question|reason|notes|summary|rules|tree|payload|error|context|bio|html)/', $column) === 1) {
            $blueprint->longText($column, nullable: true);

            return;
        }

        $blueprint->nullableString($column, 255);
    }
}
