<?php

declare(strict_types=1);

namespace Marktic\Offers\Utility;

use Marktic\Offers\OffersServiceProvider;
use Nip\Utility\Traits\SingletonTrait;

class PackageConfig extends \ByTIC\PackageBase\Utility\PackageConfig
{
    use SingletonTrait;

    protected $name = OffersServiceProvider::NAME;

    public static function configPath(): string
    {
        return dirname(__DIR__, 2) . '/config/mkt_offers.php';
    }

    public static function tableName(string $name, ?string $default = null): ?string
    {
        return static::instance()->get('tables.' . $name, $default);
    }

    public static function databaseConnection(): ?string
    {
        return static::instance()->get('database.connection');
    }

    public static function timezone(): \DateTimeZone
    {
        return new \DateTimeZone(static::instance()->get('timezone') ?: date_default_timezone_get());
    }

    public static function shouldRunMigrations(): bool
    {
        return (bool) static::instance()->get('database.migrations', true);
    }
}
