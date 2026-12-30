<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Actions;

use mysqli;
use mysqli_result;
use PDO;
use RuntimeException;
use WeakMap;

/**
 * Runs the package's queries on the host connection. bytic/database hands out
 * a mysqli handle, other hosts and the tests use PDO.
 */
final class RedemptionConnection
{
    private static int $savepointSequence = 0;

    /** @var WeakMap<mysqli, true>|null mysqli can't report an open transaction, so the ones opened here are tracked. */
    private static ?WeakMap $mysqliTransactions = null;

    public function __construct(private PDO|mysqli $connection)
    {
    }

    public function driver(): string
    {
        return $this->connection instanceof mysqli
            ? 'mysql'
            : (string) $this->connection->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    public function begin(): ?string
    {
        if ($this->driver() === 'sqlite' || $this->inTransaction()) {
            $savepoint = 'offers_action_' . ++self::$savepointSequence;
            $this->run('SAVEPOINT ' . $savepoint);

            return $savepoint;
        }

        if ($this->connection instanceof mysqli) {
            $this->connection->begin_transaction();
            self::mysqliTransactions()[$this->connection] = true;
        } else {
            $this->connection->beginTransaction();
        }

        return null;
    }

    public function commit(?string $savepoint): void
    {
        if ($savepoint !== null) {
            $this->run('RELEASE SAVEPOINT ' . $savepoint);

            return;
        }

        $this->connection->commit();
        $this->forgetTransaction();
    }

    public function rollBack(?string $savepoint): void
    {
        if ($savepoint !== null) {
            $this->run('ROLLBACK TO SAVEPOINT ' . $savepoint);
            $this->run('RELEASE SAVEPOINT ' . $savepoint);

            return;
        }

        if ($this->inTransaction()) {
            $this->connection->rollBack();
            $this->forgetTransaction();
        }
    }

    public function execute(string $sql, array $parameters = []): void
    {
        $this->run($sql, $parameters);
    }

    public function fetchOne(string $sql, array $parameters = []): array|false
    {
        return $this->fetchAll($sql, $parameters)[0] ?? false;
    }

    /** @return list<array<string, mixed>> */
    public function fetchAll(string $sql, array $parameters = []): array
    {
        $result = $this->run($sql, $parameters);

        return $result instanceof mysqli_result
            ? $result->fetch_all(MYSQLI_ASSOC)
            : $result->fetchAll(PDO::FETCH_ASSOC);
    }

    public function fetchColumn(string $sql, array $parameters = []): mixed
    {
        $row = $this->fetchOne($sql, $parameters);

        return $row === false ? false : reset($row);
    }

    public function lastInsertId(): string|false
    {
        return $this->connection instanceof mysqli
            ? (string) $this->connection->insert_id
            : $this->connection->lastInsertId();
    }

    private function run(string $sql, array $parameters = []): mixed
    {
        if ($this->connection instanceof mysqli) {
            $result = $parameters === []
                ? $this->connection->query($sql)
                : $this->connection->execute_query($sql, array_values($parameters));
        } elseif ($parameters === []) {
            $result = $this->connection->query($sql);
        } else {
            $result = $this->connection->prepare($sql);
            $result = $result !== false && $result->execute($parameters) ? $result : false;
        }

        if ($result === false) {
            throw new RuntimeException('Unable to execute an Offers database operation.');
        }

        return $result;
    }

    private function inTransaction(): bool
    {
        return $this->connection instanceof mysqli
            ? isset(self::mysqliTransactions()[$this->connection])
            : $this->connection->inTransaction();
    }

    private function forgetTransaction(): void
    {
        if ($this->connection instanceof mysqli) {
            unset(self::mysqliTransactions()[$this->connection]);
        }
    }

    /** @return WeakMap<mysqli, true> */
    private static function mysqliTransactions(): WeakMap
    {
        return self::$mysqliTransactions ??= new WeakMap();
    }
}
