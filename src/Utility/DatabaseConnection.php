<?php

declare(strict_types=1);

namespace Marktic\Offers\Utility;

use PDO;
use RuntimeException;

final class DatabaseConnection
{
    public static function resolve(): PDO
    {
        if (!function_exists('app')) {
            throw new RuntimeException('The Offers package requires a host database connection or an injected connection.');
        }

        $connection = \app('db')->connection(PackageConfig::databaseConnection());
        $pdo = $connection->getPdo();
        if ($pdo instanceof \Closure) {
            $pdo = $pdo();
        }

        if ($pdo instanceof PDO) {
            return $pdo;
        }

        throw new RuntimeException(
            'The configured host connection does not expose PDO; inject a PDO configured with the same database DSN.',
        );
    }
}
