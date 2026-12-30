<?php

declare(strict_types=1);

namespace Marktic\Offers\Codes\Actions;

use Marktic\Offers\Offers\Models\Offer;
use Marktic\Offers\Utility\OffersModels;

class CountOfferCodes extends AbstractCodeAction
{
    public function handle(Offer $offer): CodeCounts
    {
        return OffersModels::codes()->countForOffer($offer->id);
    }
}
