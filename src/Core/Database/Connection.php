<?php

declare(strict_types=1);

namespace App\Core\Database;

use Closure;
use PDO;
use PDOException;
use PDOStatement;
use Throwable;

/**
 * Thin PDO wrapper: lazy connections, real prepared statements, nested transactions,
 * and an optional read replica for catalog queries.
 */
final class Connection
{
    private ?PDO $writer = null;

    private ?PDO $reader = null;

    private int $transactionLevel = 0;

    /**
     * @param array{driver?: string, host: string, port: int, database: string, username: string, password: string, read_host?: string|null} $config
     */
    public function __construct(private readonly array $config)
    {
    }

    public static function fromPdo(PDO $pdo): self
    {
        $connection = new self(['host' => '', 'port' => 0, 'database' => '', 'username' => '', 'password' => '']);
        $connection->writer = self::configure($pdo);

        return $connection;
    }

    public function pdo(): PDO
    {
        return $this->writer ??= $this->connect($this->config['host']);
    }

    /**
     * @param array<int|string, mixed> $bindings
     * @return list<array<string, mixed>>
     */
    public function select(string $sql, array $bindings = [], bool $useReplica = false): array
    {
        $pdo = $useReplica && $this->transactionLevel === 0 ? $this->readPdo() : $this->pdo();

        /** @var list<array<string, mixed>> */
        return $this->run($pdo, $sql, $bindings)->fetchAll();
    }

    /**
     * @param array<int|string, mixed> $bindings
     * @return array<string, mixed>|null
     */
    public function selectOne(string $sql, array $bindings = [], bool $useReplica = false): ?array
    {
        $rows = $this->select($sql, $bindings, $useReplica);

        return $rows[0] ?? null;
    }

    /** @param array<int|string, mixed> $bindings */
    public function scalar(string $sql, array $bindings = [], bool $useReplica = false): mixed
    {
        $row = $this->selectOne($sql, $bindings, $useReplica);

        return $row === null ? null : reset($row);
    }

    /** @param array<string, mixed> $values Column => value. Returns the new id. */
    public function insert(string $table, array $values): int
    {
        $columns = array_keys($values);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->quoteIdentifier($table),
            implode(', ', array_map($this->quoteIdentifier(...), $columns)),
            implode(', ', array_fill(0, count($columns), '?')),
        );
        $this->run($this->pdo(), $sql, array_values($values));

        return (int) $this->pdo()->lastInsertId();
    }

    /** @param array<int|string, mixed> $bindings Returns affected rows. */
    public function execute(string $sql, array $bindings = []): int
    {
        return $this->run($this->pdo(), $sql, $bindings)->rowCount();
    }

    /**
     * Runs the callback in a transaction (savepoints for nested calls).
     *
     * @template T
     * @param Closure(Connection): T $callback
     * @return T
     */
    public function transaction(Closure $callback): mixed
    {
        $pdo = $this->pdo();
        if ($this->transactionLevel === 0) {
            $pdo->beginTransaction();
        } else {
            $pdo->exec('SAVEPOINT sp' . $this->transactionLevel);
        }
        $this->transactionLevel++;

        try {
            $result = $callback($this);
            $this->transactionLevel--;
            if ($this->transactionLevel === 0) {
                $pdo->commit();
            } else {
                $pdo->exec('RELEASE SAVEPOINT sp' . $this->transactionLevel);
            }

            return $result;
        } catch (Throwable $e) {
            $this->transactionLevel--;
            if ($this->transactionLevel === 0) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
            } else {
                $pdo->exec('ROLLBACK TO SAVEPOINT sp' . $this->transactionLevel);
            }
            throw $e;
        }
    }

    public function inTransaction(): bool
    {
        return $this->transactionLevel > 0;
    }

    public static function isUniqueViolation(PDOException $e): bool
    {
        // 1062 = duplicate entry. Other 23000 errors (e.g. foreign keys) must not be treated as "taken".
        return (int) ($e->errorInfo[1] ?? 0) === 1062;
    }

    public function quoteIdentifier(string $name): string
    {
        return '`' . str_replace('`', '``', $name) . '`';
    }

    /** @param array<int|string, mixed> $bindings */
    private function run(PDO $pdo, string $sql, array $bindings): PDOStatement
    {
        $statement = $pdo->prepare($sql);
        foreach ($bindings as $key => $value) {
            $param = is_int($key) ? $key + 1 : (str_starts_with($key, ':') ? $key : ':' . $key);
            $type = match (true) {
                is_int($value) => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                $value === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            $statement->bindValue($param, $value, $type);
        }
        $statement->execute();

        return $statement;
    }

    private function readPdo(): PDO
    {
        $readHost = $this->config['read_host'] ?? null;
        if ($readHost === null || $readHost === '') {
            return $this->pdo();
        }

        return $this->reader ??= $this->connect($readHost);
    }

    private function connect(string $host): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $host,
            $this->config['port'],
            $this->config['database'],
        );

        $pdo = self::configure(new PDO($dsn, $this->config['username'], $this->config['password'], [
            PDO::ATTR_TIMEOUT => 5,
        ]));
        // Match the tables' collation. Without it, MariaDB 11 hosts default the connection to
        // utf8mb4_general_ci and some string comparisons fail with "Illegal mix of collations".
        $pdo->exec('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');

        return $pdo;
    }

    private static function configure(PDO $pdo): PDO
    {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        $pdo->setAttribute(PDO::ATTR_STRINGIFY_FETCHES, false);

        return $pdo;
    }
}
