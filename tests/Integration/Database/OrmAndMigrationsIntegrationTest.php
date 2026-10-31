<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Contracts\ConnectionInterface;
use App\Database\MigrationRunner;
use App\Database\SchemaBuilder;
use App\Database\SeederRunner;
use App\Entities\AuditLog;
use App\Entities\EntityCollection;
use App\Entities\PasswordResetToken;
use App\Entities\Role;
use App\Entities\User;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\PivotColumn;
use App\Enums\RoleColumn;
use App\Enums\SortDirection;
use App\Enums\TableName;
use App\Enums\UserColumn;
use App\Enums\UserRelation;
use App\Enums\UserStatus;
use App\Exceptions\DatabaseException;
use App\Kernel\Application;
use App\Repositories\UserRepository;
use PHPUnit\Framework\TestCase;

final class OrmAndMigrationsIntegrationTest extends TestCase
{
    private Application $app;
    private ConnectionInterface $connection;
    private MigrationRunner $migrations;
    private SchemaBuilder $schema;

    protected function setUp(): void
    {
        $this->app = new Application();
        $this->app->boot();

        $conn = $this->app->container()->get(ConnectionInterface::class);
        $migrations = $this->app->container()->get(MigrationRunner::class);
        $schema = $this->app->container()->get(SchemaBuilder::class);

        self::assertInstanceOf(ConnectionInterface::class, $conn);
        self::assertInstanceOf(MigrationRunner::class, $migrations);
        self::assertInstanceOf(SchemaBuilder::class, $schema);

        $this->connection = $conn;
        $this->migrations = $migrations;
        $this->schema = $schema;

        if ($this->connection->driver() !== 'sqlite') {
            $this->migrations->rollback();
        }
        $this->migrations->migrate();
    }

    public function test_migrations_run_forward_and_back_and_seeders_populate_roles(): void
    {
        self::assertTrue($this->schema->hasTable(TableName::USERS));
        self::assertTrue($this->schema->hasTable(TableName::ROLES));

        $seeder = $this->app->container()->get(SeederRunner::class);
        self::assertInstanceOf(SeederRunner::class, $seeder);
        $seeded = $seeder->run();

        self::assertNotEmpty($seeded);
        self::assertSame(1, Role::count());
        self::assertSame(1, User::count());

        $rolledBack = $this->migrations->rollback();
        self::assertNotEmpty($rolledBack);
        self::assertFalse($this->schema->hasTable(TableName::USERS));
    }

    public function test_chainable_entity_api_soft_deletes_optimistic_lock_and_mass_assignment(): void
    {
        $user = (new User())->fill([
            UserColumn::NAME->value => 'Ada Lovelace',
            UserColumn::EMAIL->value => 'ada@example.com',
            UserColumn::PASSWORD_HASH->value => 'hashed-secret',
            UserColumn::STATUS->value => UserStatus::PENDING,
            UserColumn::LOCALE->value => Locale::EN,
        ])->save();

        $userId = $user->id();
        self::assertNotNull($userId);
        self::assertSame(UserStatus::PENDING, $user->status());
        self::assertArrayNotHasKey(UserColumn::PASSWORD_HASH->value, $user->toArray());

        $copyOne = User::find($userId);
        $copyTwo = User::find($userId);
        self::assertInstanceOf(User::class, $copyOne);
        self::assertInstanceOf(User::class, $copyTwo);

        $copyOne->update([UserColumn::STATUS->value => UserStatus::ACTIVE]);

        try {
            $copyTwo->update([UserColumn::NAME->value => 'Stale Update']);
            self::fail('Expected optimistic lock conflict');
        } catch (DatabaseException $exception) {
            self::assertSame(LangKey::ERROR_OPTIMISTIC_LOCK, $exception->langKey);
        }

        try {
            (new User())->fill(['id' => 999]);
            self::fail('Expected mass assignment rejection');
        } catch (DatabaseException $exception) {
            self::assertSame(LangKey::ERROR_MASS_ASSIGNMENT, $exception->langKey);
        }

        $nestedResult = $this->connection->transaction(fn(): mixed => $this->connection->transaction(function () use ($userId): string {
            User::where(UserColumn::ID, $userId)->increment('version', 2);

            return 'committed';
        }));
        self::assertSame('committed', $nestedResult);
        $reloadedAfterIncrement = User::find($userId);
        self::assertInstanceOf(User::class, $reloadedAfterIncrement);
        $versionVal = $reloadedAfterIncrement->get('version');
        self::assertSame(4, is_numeric($versionVal) ? (int) $versionVal : 0);

        $page = User::orderBy(UserColumn::ID, SortDirection::DESC)->paginate(10, 1);
        self::assertSame(1, $page['total']);
        $cursorPage = User::query()->cursorPaginate(10);
        self::assertFalse($cursorPage['has_more']);
        self::assertNull($cursorPage['next_cursor']);

        $copyOne->delete();
        self::assertSame(0, User::count());
        self::assertSame(1, User::query()->withTrashed()->count());
    }

    public function test_relations_and_query_counter_proves_no_n_plus_1_on_eager_loading(): void
    {
        $repo = $this->app->container()->get(UserRepository::class);
        self::assertInstanceOf(UserRepository::class, $repo);

        $role = (new Role())->fill([
            RoleColumn::SLUG->value => 'editor',
            RoleColumn::NAME_KEY->value => LangKey::COMMON_STATUS_OK->value,
        ])->save();
        $roleId = $role->id();
        self::assertNotNull($roleId);

        for ($i = 1; $i <= 5; $i++) {
            $u = (new User())->fill([
                UserColumn::NAME->value => 'User ' . $i,
                UserColumn::EMAIL->value => 'user' . $i . '@example.com',
                UserColumn::PASSWORD_HASH->value => 'hash',
                UserColumn::STATUS->value => UserStatus::PENDING,
                UserColumn::LOCALE->value => Locale::EN,
            ])->save();

            $uid = $u->id();
            self::assertNotNull($uid);
            $repo->assignRole($uid, $roleId);

            (new AuditLog())->fill([
                PivotColumn::USER_ID->value => $uid,
                'event' => 'registered',
                'context_json' => '{}',
                'ip_address' => '127.0.0.1',
            ])->save();

            (new PasswordResetToken())->fill([
                PivotColumn::USER_ID->value => $uid,
                'token_hash' => 'hash-' . $i,
                'expires_at' => '2030-01-01T00:00:00+00:00',
                'used_at' => null,
            ])->save();
        }

        $this->connection->resetQueryCount();

        $users = User::with([
            UserRelation::ROLES,
            UserRelation::AUDIT_LOGS,
            UserRelation::PASSWORD_RESET,
        ])->findAll();

        $queriesDuringEagerLoad = $this->connection->queryCount();
        self::assertSame(5, $users->count());
        self::assertLessThanOrEqual(5, $queriesDuringEagerLoad);

        foreach ($users as $loadedUser) {
            self::assertInstanceOf(User::class, $loadedUser);
            $roles = $loadedUser->relation(UserRelation::ROLES);
            $logs = $loadedUser->relation(UserRelation::AUDIT_LOGS);
            $reset = $loadedUser->relation(UserRelation::PASSWORD_RESET);

            self::assertInstanceOf(EntityCollection::class, $roles);
            self::assertSame(1, $roles->count());
            self::assertInstanceOf(EntityCollection::class, $logs);
            self::assertSame(1, $logs->count());
            self::assertInstanceOf(PasswordResetToken::class, $reset);
        }

        self::assertSame($queriesDuringEagerLoad, $this->connection->queryCount());
    }

    public function test_mariadb_schema_builder_uses_innodb_utf8mb4_and_scopes_has_table_to_database(): void
    {
        $recorder = new class implements ConnectionInterface {
            public string $lastExecutedSql = '';
            public string $lastSelectedSql = '';
            public array $selectedBindings = [];

            public function driver(): string
            {
                return 'mysql';
            }

            public function select(string $statement, array $bindings = []): array
            {
                $this->lastSelectedSql = $statement;
                $this->selectedBindings[] = $bindings;

                return [['TABLE_NAME' => 'users']];
            }

            public function execute(string $statement, array $bindings = []): int
            {
                $this->lastExecutedSql = $statement;

                return 1;
            }

            public function lastInsertId(): int
            {
                return 1;
            }

            public function transaction(callable $callback): mixed
            {
                return $callback($this);
            }

            public function queryCount(): int
            {
                return 0;
            }

            public function resetQueryCount(): void {}

            public function table(TableName|string $table): \App\Database\QueryBuilder
            {
                return new \App\Database\QueryBuilder($this, $table);
            }
        };

        $schema = new SchemaBuilder($recorder);
        $schema->create(TableName::USERS)
            ->id()
            ->string('email', 190)
            ->build();

        self::assertStringContainsString('BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY', $recorder->lastExecutedSql);
        self::assertStringContainsString('ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci', $recorder->lastExecutedSql);

        self::assertTrue($schema->hasTable(TableName::USERS));
        self::assertStringContainsString('TABLE_SCHEMA = DATABASE()', $recorder->lastSelectedSql);
        self::assertSame([['users']], $recorder->selectedBindings);
    }

    public function test_table_blueprint_long_text_emits_driver_appropriate_column_definitions(): void
    {
        $sqliteBlueprint = new \App\Database\TableBlueprint('sqlite');
        $sqliteBlueprint->longText('draft_tree')->longText('notes', nullable: true);
        self::assertSame('draft_tree TEXT NOT NULL, notes TEXT NULL', $sqliteBlueprint->compileColumns());

        $mysqlBlueprint = new \App\Database\TableBlueprint('mysql');
        $mysqlBlueprint->longText('draft_tree')->longText('notes', nullable: true);
        self::assertSame('draft_tree LONGTEXT NOT NULL, notes LONGTEXT NULL', $mysqlBlueprint->compileColumns());
    }

    public function test_fluent_chainable_schema_builder_create_and_build_executes_table_and_indexes(): void
    {
        $this->schema->dropIfExists('fluent_items');

        $this->schema->create('fluent_items')
            ->id()
            ->foreignId('user_id')
            ->string('title', 120)
            ->boolean('is_active', true)
            ->index('user_id', 'is_active')
            ->foreign('user_id', TableName::USERS)
            ->timestamps()
            ->build();

        self::assertTrue($this->schema->hasTable('fluent_items'));
        $this->schema->dropIfExists('fluent_items');
        self::assertFalse($this->schema->hasTable('fluent_items'));
    }
}
