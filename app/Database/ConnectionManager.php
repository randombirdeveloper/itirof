<?php

declare(strict_types=1);

namespace App\Database;

use App\Config\ConfigRepository;
use App\Contracts\ConfigInterface;
use App\Contracts\ConnectionInterface;
use App\Contracts\SiteContextInterface;
use App\Enums\ConfigKey;
use App\Enums\Environment;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Enums\TableName;
use App\Exceptions\DatabaseException;
use PDO;
use PDOException;
use Throwable;

final class ConnectionManager implements ConnectionInterface
{
    private ?PDO $pdo = null;
    private int $queryCount = 0;

    public function __construct(
        private readonly ConfigInterface $config = new ConfigRepository(),
        private ?SiteContextInterface $siteContext = null,
    ) {}

    public function setSiteContext(?SiteContextInterface $siteContext): void
    {
        $this->siteContext = $siteContext;
    }

    public function siteContext(): ?SiteContextInterface
    {
        return $this->siteContext;
    }

    public function driver(): string
    {
        return $this->config->getString(ConfigKey::DB_DRIVER, 'sqlite');
    }

    public function select(string $statement, array $bindings = []): array
    {
        try {
            $pdo = $this->pdo();
            $stmt = $pdo->prepare($statement);
            $stmt->execute($bindings);
            $this->queryCount++;

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            throw new DatabaseException(LangKey::ERROR_DATABASE_QUERY, HttpStatus::INTERNAL_SERVER_ERROR, [], $exception);
        }
    }

    public function execute(string $statement, array $bindings = []): int
    {
        try {
            $pdo = $this->pdo();
            $stmt = $pdo->prepare($statement);
            $stmt->execute($bindings);
            $this->queryCount++;

            return $stmt->rowCount();
        } catch (PDOException $exception) {
            throw new DatabaseException(LangKey::ERROR_DATABASE_QUERY, HttpStatus::INTERNAL_SERVER_ERROR, [], $exception);
        }
    }

    public function lastInsertId(): int
    {
        $id = $this->pdo()->lastInsertId();

        return is_numeric($id) ? (int) $id : 0;
    }

    public function transaction(callable $callback): mixed
    {
        $pdo = $this->pdo();
        if ($pdo->inTransaction()) {
            return $callback($this);
        }

        try {
            $pdo->beginTransaction();
            $result = $callback($this);
            $pdo->commit();

            return $result;
        } catch (Throwable $exception) {
            if ($this->pdo?->inTransaction() === true) {
                $pdo->rollBack();
            }
            if ($exception instanceof PDOException) {
                throw new DatabaseException(LangKey::ERROR_DATABASE_QUERY, HttpStatus::INTERNAL_SERVER_ERROR, [], $exception);
            }

            throw $exception;
        }
    }

    public function queryCount(): int
    {
        return $this->queryCount;
    }

    public function resetQueryCount(): void
    {
        $this->queryCount = 0;
    }

    public function table(TableName|string $table): QueryBuilder
    {
        $raw = $table instanceof TableName ? $table->value : $table;
        $resolved = $this->siteContext !== null ? $this->siteContext->prefixTable($raw) : $raw;

        return new QueryBuilder($this, $resolved);
    }

    private function pdo(): PDO
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }

        $driver = $this->driver();
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        if ($driver !== 'sqlite' && $this->config->environment() !== Environment::TESTING) {
            $options[PDO::ATTR_PERSISTENT] = true;
        }

        try {
            if ($driver === 'sqlite') {
                $dbName = $this->config->getString(ConfigKey::DB_NAME, ':memory:');
                $this->pdo = new PDO('sqlite:' . $dbName, null, null, $options);
                $this->pdo->exec('PRAGMA foreign_keys = ON');

                return $this->pdo;
            }

            $host = $this->config->getString(ConfigKey::DB_HOST, 'mariadb');
            $port = $this->config->getInt(ConfigKey::DB_PORT, 3306);
            $dbName = $this->config->getString(ConfigKey::DB_NAME, 'framework');
            $user = $this->config->getString(ConfigKey::DB_USER, 'framework_user');
            $password = $this->config->getString(ConfigKey::DB_PASSWORD, '');

            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $dbName);
            $this->pdo = new PDO($dsn, $user, $password, $options);

            return $this->pdo;
        } catch (PDOException $exception) {
            throw new DatabaseException(LangKey::ERROR_DATABASE_QUERY, HttpStatus::INTERNAL_SERVER_ERROR, [], $exception);
        }
    }
}
