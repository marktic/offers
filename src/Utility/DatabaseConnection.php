<?php

declare(strict_types=1);

namespace Marktic\Offers\Utility;

use mysqli;
use PDO;
use RuntimeException;

final class DatabaseConnection
{
    public static function resolve(): PDO|mysqli
    {
        if (!function_exists('app')) {
            throw new RuntimeException('The Offers package requires a host database connection or an injected connection.');
        }

        $connection = \app('db')->connection(PackageConfig::databaseConnection());
        $pdo = $connection->getPdo();
        if ($pdo instanceof \Closure) {
            $pdo = $pdo();
        }

        // bytic/database keeps its mysqli handle in the same property.
        if ($pdo instanceof PDO || $pdo instanceof mysqli) {
            return $pdo;
        }

        throw new RuntimeException(
            'The configured host connection exposes neither PDO nor mysqli; inject a connection to the same database.',
        );
    }
}
