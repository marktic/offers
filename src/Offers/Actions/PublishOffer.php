<?php

declare(strict_types=1);

namespace Marktic\Offers\Offers\Actions;

use Marktic\Offers\Offers\Types\OfferStatus;
use Marktic\Offers\Offers\Types\OfferType;
use Marktic\Offers\Redemptions\Actions\AbstractRedemptionAction;
use Marktic\Offers\Utility\OffersModels;
use Nip\Records\Record;

class PublishOffer extends AbstractRedemptionAction
{
    public function handle(int $id, ?Record $tenant = null): \Marktic\Offers\Offers\Models\Offer
    {
        return $this->transaction(function () use ($id, $tenant): \Marktic\Offers\Offers\Models\Offer {
            if ($id < 1) {
                throw new \InvalidArgumentException('Offer id must be positive.');
            }

            $offer = $this->lockOffer($id, $tenant);
            $this->lockPartner((int) $offer['partner_id'], $tenant);
            OfferType::validateAttributes((string) $offer['type'], [
                ...$offer,
                'status' => OfferStatus::Published->value,
            ]);

            $now = $this->now();
            $offers = $this->table(OffersModels::OFFERS, \Marktic\Offers\Offers\Models\Offers::TABLE);
            $this->database()->execute(
                'UPDATE ' . $offers . ' SET status = ?, updated_at = ? WHERE id = ?',
                [OfferStatus::Published->value, $now, $id],
            );
            $offer['status'] = OfferStatus::Published->value;
            $offer['updated_at'] = $now;

            return new \Marktic\Offers\Offers\Models\Offer($offer);
        });
    }
}
