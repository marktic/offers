<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Support;

use Nip\Database\Adapters\AbstractAdapter;
use PDO;

/** Runs the queries of the models on SQLite, without the parts that only MySQL knows. */
final class SqliteQueryAdapter extends AbstractAdapter
{
    public function __construct(private PDO $pdo)
    {
    }

    public function query($sql)
    {
        $sql = preg_replace(['/ FOR UPDATE$/', '/^START TRANSACTION$/', '/^(DELETE .*) LIMIT 1$/s'], ['', 'BEGIN', '$1'], $sql);
        $statement = $this->pdo->query($sql);

        return $statement->columnCount() > 0 ? new \ArrayIterator($statement->fetchAll(PDO::FETCH_ASSOC)) : true;
    }

    public function fetchAssoc($result)
    {
        $row = $result->current();
        $result->next();

        return $row;
    }

    public function numRows($result)
    {
        return $result->count();
    }

    public function freeResults($result): void
    {
    }

    public function quote($value)
    {
        return $this->pdo->quote((string) $value);
    }

    public function cleanData($data)
    {
        return str_replace("'", "''", (string) $data);
    }

    public function lastInsertID()
    {
        return $this->pdo->lastInsertId();
    }

    public function affectedRows()
    {
        return 0;
    }

    public function error()
    {
        return implode(' ', $this->pdo->errorInfo());
    }

    public function connect($host = false, $user = false, $password = false, $database = false, $newLink = false)
    {
        return $this->pdo;
    }

    public function describeTable($table)
    {
        return false;
    }

    public function disconnect(): void
    {
    }
}
