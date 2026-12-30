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
            $this->lockOffer($id, $tenant);
            $redemptions = $this->table(
                OffersModels::REDEMPTIONS,
                \Marktic\Offers\Redemptions\Models\Redemptions::TABLE,
            );
            $sql = 'SELECT id FROM ' . $redemptions . ' WHERE offer_id = ?';
            if ($this->driver() !== 'sqlite') {
                $sql .= ' FOR UPDATE';
            }
            if ($this->database()->fetchOne($sql, [$id]) !== false) {
                throw new RedemptionStateException('Offers with redemption history cannot be deleted; archive them instead.');
            }

            $pivot = $this->table(OffersModels::OFFER_CATEGORIES, OffersModels::OFFER_CATEGORIES_TABLE);
            $offers = $this->table(OffersModels::OFFERS, \Marktic\Offers\Offers\Models\Offers::TABLE);
            $this->database()->execute('DELETE FROM ' . $this->codesTable() . ' WHERE offer_id = ?', [$id]);
            $this->database()->execute('DELETE FROM ' . $pivot . ' WHERE offer_id = ?', [$id]);
            $this->database()->execute('DELETE FROM ' . $offers . ' WHERE id = ?', [$id]);
        });
    }
}
