<?php

declare(strict_types=1);

namespace Marktic\Offers\Codes\Actions;

use Marktic\Offers\Codes\CodeList;
use Marktic\Offers\Utility\OffersModels;
use Nip\Records\Record;

class AddOfferCodes extends AbstractCodeAction
{
    private const CHUNK = 500;

    public function handle(int $offerId, CodeList $list, ?Record $tenant = null): AddOfferCodesResult
    {
        return $this->transaction(function () use ($offerId, $list, $tenant): AddOfferCodesResult {
            $this->lockUniqueCodeOffer($offerId, $tenant);
            $now = $this->now();
            $added = 0;
            foreach (array_chunk($list->codes, self::CHUNK) as $codes) {
                $added += OffersModels::codes()->addToOffer($offerId, $codes, $now);
            }

            return new AddOfferCodesResult($added, count($list->codes) - $added + $list->repeated);
        });
    }
}
