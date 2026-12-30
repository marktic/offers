<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Support;

use Marktic\Offers\Offers\Actions\CreateOffer;
use Marktic\Offers\Offers\Models\Offer;
use Marktic\Offers\Redemptions\Actions\ClaimOffer;
use Marktic\Offers\Redemptions\Actions\RedemptionConnection;
use Marktic\Offers\Redemptions\Eligibility\EligibilityPolicyInterface;
use Marktic\Offers\Utility\OffersModels;
use mysqli;
use Nip\Container\Container;
use Nip\Database\Connections\Connection;
use Nip\Database\Connections\ConnectionFactory;
use Nip\Records\Record;
use PDO;
use Phinx\Db\Adapter\MysqlAdapter;
use PHPUnit\Framework\TestCase;

/**
 * Runs on an in-memory SQLite database. Set OFFERS_TEST_MYSQL_SOCKET to the
 * socket of a disposable MySQL server to run the same tests through mysqli,
 * the handle bytic/database gives the package in production. They drop and
 * recreate the tables of its `offers_test` database. Set
 * OFFERS_TEST_MYSQL_DATABASE to use another one, to run parts in parallel.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected PDO|mysqli $connection;

    protected RedemptionConnection $database;

    protected function setUp(): void
    {
        $socket = getenv('OFFERS_TEST_MYSQL_SOCKET') ?: null;
        if ($socket !== null) {
            $database = getenv('OFFERS_TEST_MYSQL_DATABASE') ?: 'offers_test';
            ini_set('mysqli.default_socket', $socket);
            $host = (new ConnectionFactory())->make([
                'driver' => 'mysql',
                'host' => 'localhost',
                'username' => 'root',
                'password' => '',
                'database' => $database,
                'prefix' => '',
            ]);
            $this->connection = $host->getPdo();
            $pdo = new PDO('mysql:unix_socket=' . $socket . ';dbname=' . $database, 'root', '');
        } else {
            $this->connection = $pdo = new PDO('sqlite::memory:');
            $host = new SqliteConnection($pdo);
        }
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->migrate($pdo, $socket !== null ? 'mysql' : 'sqlite');
        $this->useHostConnection($host);
        $this->database = new RedemptionConnection($this->connection);
    }

    /** Repositories are shared between tests and keep their connection and loaded records. */
    private function useHostConnection(Connection $connection): void
    {
        $container = Container::getInstance();
        $container->set('db.connection', $connection);
        $container->set('db', new class ($connection) {
            public function __construct(private Connection $connection)
            {
            }

            public function connection(): Connection
            {
                return $this->connection;
            }
        });
        $repositories = [
            OffersModels::partners(),
            OffersModels::categories(),
            OffersModels::offers(),
            OffersModels::redemptions(),
            OffersModels::codes(),
        ];
        foreach ($repositories as $repository) {
            $repository->setDB($connection);
            $repository->getRegistry()->clear();
        }
    }

    protected function tenant(int $id): Record
    {
        $tenant = new Record();
        $tenant->id = $id;
        $tenant->setManager(new TenantRecordManager());

        return $tenant;
    }

    protected function createPartner(?Record $tenant = null, string $status = 'active'): int
    {
        $this->database->execute(
            'INSERT INTO mkt_offers_partners (uuid, name, slug, status, tenant, tenant_id) VALUES (?, ?, ?, ?, ?, ?)',
            [uniqid('', true), 'Partner', uniqid('partner-'), $status, $tenant ? 'host-site' : null, $tenant?->id],
        );

        return (int) $this->database->lastInsertId();
    }

    /** @param array<string, mixed> $attributes */
    protected function createOffer(array $attributes = [], ?Record $tenant = null): Offer
    {
        return (new CreateOffer($this->connection))->handle($attributes + [
            'partner_id' => $attributes['partner_id'] ?? $this->createPartner($tenant),
            'name' => 'Offer',
            'type' => 'discount_code',
            'code' => 'SHARED',
            'status' => 'published',
            'eligibility' => ['rule' => 'test'],
        ] + ($tenant !== null ? ['tenant' => $tenant] : []));
    }

    protected function claimAction(bool $eligible = true): ClaimOffer
    {
        return new ClaimOffer($this->connection, new class ($eligible) implements EligibilityPolicyInterface {
            public function __construct(private bool $eligible)
            {
            }

            public function isEligible(
                Offer $offer,
                string $subjectType,
                string $subjectId,
                array $context = [],
            ): bool {
                return $this->eligible;
            }
        });
    }

    private function migrate(PDO $pdo, string $adapterName): void
    {
        $options = ['connection' => $pdo, 'name' => $adapterName === 'mysql' ? $pdo->query('SELECT DATABASE()')->fetchColumn() : ':memory:'];
        $adapter = $adapterName === 'mysql' ? new MysqlAdapter($options) : new SqliteAdapter($options);
        if ($adapterName === 'mysql') {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
                $pdo->exec('DROP TABLE `' . $table . '`');
            }
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }

        $files = glob(dirname(__DIR__, 2) . '/database/migrations/*.php');
        if ($adapterName === 'mysql') {
            array_push($files, ...glob(dirname(__DIR__, 2) . '/vendor/bytic/medialibrary/migrations/*.php'));
        }
        foreach ($files as $file) {
            require_once $file;
            $name = str_replace(' ', '', ucwords(str_replace('_', ' ', substr(basename($file, '.php'), 15))));
            $migration = new $name('test', (int) basename($file));
            $migration->setAdapter($adapter);
            $migration->change();
        }
    }
}
