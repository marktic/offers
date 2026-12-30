<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Redemptions;

use Marktic\Offers\Redemptions\Actions\RedemptionConnection;
use PDO;
use PHPUnit\Framework\TestCase;

final class RedemptionConnectionTest extends TestCase
{
    public function testSqliteTransactionRollsBackSavepointWrites(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $database = new RedemptionConnection($pdo);
        $database->execute('CREATE TABLE redemptions (id INTEGER PRIMARY KEY)');

        $savepoint = $database->begin();
        $database->execute('INSERT INTO redemptions (id) VALUES (?)', [1]);
        $database->rollBack($savepoint);

        self::assertSame(0, (int) $database->fetchColumn('SELECT COUNT(*) FROM redemptions'));
    }

    public function testSqliteTransactionCommitsSavepointWrites(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $database = new RedemptionConnection($pdo);
        $database->execute('CREATE TABLE redemptions (id INTEGER PRIMARY KEY)');

        $savepoint = $database->begin();
        $database->execute('INSERT INTO redemptions (id) VALUES (?)', [1]);
        $database->commit($savepoint);

        self::assertSame(1, (int) $database->fetchColumn('SELECT COUNT(*) FROM redemptions'));
    }
}
