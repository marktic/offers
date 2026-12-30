<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Support;

use PDO;
use PDOStatement;

/** Reads and changes rows without the models, to check what they saved. */
final class RawDatabase
{
    public function __construct(private PDO $pdo)
    {
    }

    public function execute(string $sql, array $parameters = []): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return $statement;
    }

    public function fetchOne(string $sql, array $parameters = []): array|false
    {
        return $this->execute($sql, $parameters)->fetch(PDO::FETCH_ASSOC);
    }

    public function fetchAll(string $sql, array $parameters = []): array
    {
        return $this->execute($sql, $parameters)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function fetchColumn(string $sql, array $parameters = []): mixed
    {
        return $this->execute($sql, $parameters)->fetchColumn();
    }

    public function lastInsertId(): string|false
    {
        return $this->pdo->lastInsertId();
    }
}
