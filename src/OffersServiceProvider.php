<?php

declare(strict_types=1);

namespace Marktic\Offers;

use ByTIC\PackageBase\BaseBootableServiceProvider;
use Marktic\Offers\Utility\PackageConfig;

class OffersServiceProvider extends BaseBootableServiceProvider
{
    public const NAME = 'mkt_offers';

    public function migrations(): ?string
    {
        return PackageConfig::shouldRunMigrations()
            ? dirname(__DIR__) . '/database/migrations/'
            : null;
    }

    protected function translationsPath(): string
    {
        return dirname(__DIR__) . '/resources/lang/';
    }
}
