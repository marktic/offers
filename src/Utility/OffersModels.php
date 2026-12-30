<?php

declare(strict_types=1);

namespace Marktic\Offers\Utility;

use ByTIC\PackageBase\Utility\ModelFinder;
use Marktic\Offers\Categories\Models\Categories;
use Marktic\Offers\Codes\Models\OfferCodes;
use Marktic\Offers\Offers\Models\Offers;
use Marktic\Offers\OffersServiceProvider;
use Marktic\Offers\Partners\Models\Partners;
use Marktic\Offers\Redemptions\Models\Redemptions;
use Nip\Records\Locator\ModelLocator;
use Nip\Records\RecordManager;

class OffersModels extends ModelFinder
{
    public const OFFERS = 'offers';
    public const REDEMPTIONS = 'redemptions';
    public const PARTNERS = 'partners';
    public const CATEGORIES = 'categories';
    public const CODES = 'codes';
    public const OFFER_CATEGORIES = 'offer_categories';
    public const OFFER_CATEGORIES_TABLE = 'mkt_offers_offers_categories';
    public const PARTNER_MEDIA = 'partner_media';

    public static function offers(): Offers|RecordManager
    {
        return static::getModels(self::OFFERS, Offers::class);
    }

    public static function redemptions(): Redemptions|RecordManager
    {
        return static::getModels(self::REDEMPTIONS, Redemptions::class);
    }

    public static function partners(): Partners|RecordManager
    {
        return static::getModels(self::PARTNERS, Partners::class);
    }

    public static function categories(): Categories|RecordManager
    {
        return static::getModels(self::CATEGORIES, Categories::class);
    }

    public static function codes(): OfferCodes|RecordManager
    {
        return static::getModels(self::CODES, OfferCodes::class);
    }

    protected static function getModels(string $type, string $default)
    {
        $repository = parent::getModels($type, $default);
        // Morph relations, such as MediaLibrary's, find the repository by this name.
        ModelLocator::set($repository->getMorphName(), $repository);

        return $repository;
    }

    protected static function packageName(): string
    {
        return OffersServiceProvider::NAME;
    }
}
