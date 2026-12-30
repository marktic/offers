<?php

use Marktic\Offers\Categories\Models\Categories;
use Marktic\Offers\Codes\Models\OfferCodes;
use Marktic\Offers\Offers\Models\Offers;
use Marktic\Offers\Partners\Models\Partners;
use Marktic\Offers\Redemptions\Models\Redemptions;
use Marktic\Offers\Utility\OffersModels;

return [
    'models' => [
        OffersModels::OFFERS => Offers::class,
        OffersModels::REDEMPTIONS => Redemptions::class,
        OffersModels::PARTNERS => Partners::class,
        OffersModels::CATEGORIES => Categories::class,
        OffersModels::CODES => OfferCodes::class,
    ],
    'tables' => [
        OffersModels::OFFERS => Offers::TABLE,
        OffersModels::REDEMPTIONS => Redemptions::TABLE,
        OffersModels::PARTNERS => Partners::TABLE,
        OffersModels::CATEGORIES => Categories::TABLE,
        OffersModels::CODES => OfferCodes::TABLE,
        OffersModels::OFFER_CATEGORIES => OffersModels::OFFER_CATEGORIES_TABLE,
    ],
    'database' => [
        'connection' => 'main',
        'migrations' => true,
    ],
    // Where months and years start for claim limits, such as 'Europe/Bucharest'.
    // Null uses PHP's default timezone.
    'timezone' => null,
];
