<?php

declare(strict_types=1);

namespace Marktic\Offers\Offers\Actions;

use InvalidArgumentException;
use Marktic\Offers\Redemptions\Actions\AbstractRedemptionAction;
use Marktic\Offers\Redemptions\Exceptions\RedemptionStateException;
use Marktic\Offers\Utility\OffersModels;
use Nip\Records\Record;

class DeleteOffer extends AbstractRedemptionAction
{
    public function handle(int $id, ?Record $tenant = null): void
    {
        if ($id < 1) {
            throw new InvalidArgumentException('Offer id must be positive.');
        }

        $this->transaction(function () use ($id, $tenant): void {
            $offer = $this->lockOffer($id, $tenant);
            if (OffersModels::redemptions()->lockHistory($id)) {
                throw new RedemptionStateException('Offers with redemption history cannot be deleted; archive them instead.');
            }

            OffersModels::codes()->deleteByParams(['where' => [['offer_id = ?', $id]]]);
            $this->saveCategories($offer, []);
            $offer->delete();
        });
    }
}
