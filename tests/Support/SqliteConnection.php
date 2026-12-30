<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Support;

use Nip\Database\Connections\Connection;
use Nip\Database\Metadata\Manager;
use PDO;

/** An in-memory database for the models. bytic/database itself only knows MySQL. */
final class SqliteConnection extends Connection
{
    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->setAdapter(new SqliteQueryAdapter($pdo));
    }

    public function getMetadata()
    {
        return $this->metadata ??= new class ($this->pdo) extends Manager {
            public function __construct(private PDO $pdo)
            {
            }

            public function describeTable($table)
            {
                $fields = [];
                foreach ($this->pdo->query('PRAGMA table_info(' . $table . ')') as $column) {
                    $fields[$column['name']] = [
                        'field' => $column['name'],
                        'type' => $column['type'],
                        'nullable' => !$column['notnull'],
                        'primary' => (bool) $column['pk'],
                        'default' => $column['dflt_value'],
                        'auto_increment' => $column['name'] === 'id',
                    ];
                }

                return ['fields' => $fields, 'indexes' => ['PRIMARY' => ['fields' => ['id']]]];
            }
        };
    }
}
