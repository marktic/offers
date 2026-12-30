<?php

declare(strict_types=1);

namespace Marktic\Offers\Codes\Actions;

use InvalidArgumentException;
use Marktic\Offers\Offers\Types\OfferType;
use Marktic\Offers\Redemptions\Actions\AbstractRedemptionAction;
use Nip\Records\Record;

abstract class AbstractCodeAction extends AbstractRedemptionAction
{
    /** @return array<string, mixed> */
    protected function lockUniqueCodeOffer(int $offerId, ?Record $tenant): array
    {
        $offer = $this->lockOffer($offerId, $tenant);
        if ($offer['type'] !== OfferType::UniqueCode) {
            throw new InvalidArgumentException('Only offers with unique codes have a list of codes.');
        }

        return $offer;
    }

    protected function placeholders(int $count): string
    {
        return implode(', ', array_fill(0, $count, '?'));
    }
}
