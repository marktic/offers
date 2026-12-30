<?php

declare(strict_types=1);

namespace Marktic\Offers\Offers\Actions;

use Marktic\Offers\Offers\Models\Offer;
use Marktic\Offers\Offers\Types\OfferStatus;
use Marktic\Offers\Offers\Types\OfferType;
use Marktic\Offers\Redemptions\Actions\AbstractRedemptionAction;
use Nip\Records\Record;

class PublishOffer extends AbstractRedemptionAction
{
    public function handle(int $id, ?Record $tenant = null): Offer
    {
        return $this->transaction(function () use ($id, $tenant): Offer {
            if ($id < 1) {
                throw new \InvalidArgumentException('Offer id must be positive.');
            }

            $offer = $this->lockOffer($id, $tenant);
            $this->lockPartner($offer->partner_id, $tenant);
            OfferType::validateAttributes($offer->type, [
                ...$offer->getAttributes(),
                'status' => OfferStatus::Published->value,
            ]);

            $offer->fill(['status' => OfferStatus::Published->value, 'updated_at' => $this->now()]);
            $offer->update();

            return $offer;
        });
    }
}
