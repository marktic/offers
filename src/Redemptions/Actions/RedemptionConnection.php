<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Actions;

use PDO;
use PDOStatement;

final class RedemptionConnection
{
    private static int $savepointSequence = 0;

    public function __construct(private PDO $pdo)
    {
    }

    public function driver(): string
    {
        return (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    public function begin(): ?string
    {
        if ($this->driver() === 'sqlite' || $this->pdo->inTransaction()) {
            $savepoint = 'offers_action_' . ++self::$savepointSequence;
            $this->pdo->exec('SAVEPOINT ' . $savepoint);

            return $savepoint;
        }

        $this->pdo->beginTransaction();

        return null;
    }

    public function commit(?string $savepoint): void
    {
        if ($savepoint !== null) {
            $this->pdo->exec('RELEASE SAVEPOINT ' . $savepoint);

            return;
        }

        $this->pdo->commit();
    }

    public function rollBack(?string $savepoint): void
    {
        if ($savepoint !== null) {
            $this->pdo->exec('ROLLBACK TO SAVEPOINT ' . $savepoint);
            $this->pdo->exec('RELEASE SAVEPOINT ' . $savepoint);

            return;
        }

        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    public function execute(string $sql, array $parameters = []): PDOStatement|false
    {
        if ($parameters === []) {
            return $this->pdo->query($sql);
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return $statement;
    }

    public function fetchOne(string $sql, array $parameters = []): array|false
    {
        $statement = $this->execute($sql, $parameters);
        if (!$statement instanceof PDOStatement) {
            return false;
        }

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : false;
    }

    public function fetchAll(string $sql, array $parameters = []): array
    {
        $statement = $this->execute($sql, $parameters);

        return $statement instanceof PDOStatement ? $statement->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    public function fetchColumn(string $sql, array $parameters = []): mixed
    {
        $statement = $this->execute($sql, $parameters);

        return $statement instanceof PDOStatement ? $statement->fetchColumn() : false;
    }

    public function lastInsertId(): string|false
    {
        return $this->pdo->lastInsertId();
    }
}
