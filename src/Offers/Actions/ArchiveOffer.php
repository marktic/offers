<?php

declare(strict_types=1);

namespace Marktic\Offers\Offers\Actions;

use Marktic\Offers\Offers\Models\Offer;
use Marktic\Offers\Offers\Types\OfferStatus;
use Marktic\Offers\Redemptions\Actions\AbstractRedemptionAction;
use Nip\Records\Record;

class ArchiveOffer extends AbstractRedemptionAction
{
    public function handle(int $id, ?Record $tenant = null): Offer
    {
        return $this->transaction(function () use ($id, $tenant): Offer {
            if ($id < 1) {
                throw new \InvalidArgumentException('Offer id must be positive.');
            }

            $offer = $this->lockOffer($id, $tenant);
            $offer->fill(['status' => OfferStatus::Archived->value, 'updated_at' => $this->now()]);
            $offer->update();

            return $offer;
        });
    }
}
