<?php

declare(strict_types=1);

namespace Marktic\Offers\Codes\Models\Traits;

use Marktic\Offers\Codes\Actions\CodeCounts;
use Marktic\Offers\Codes\Models\OfferCode;
use Marktic\Offers\Utility\OffersModels;

trait OfferCodesTrait
{
    public const TABLE = 'mkt_offers_codes';
    public const CONTROLLER = 'mkt_offers-codes';

    public function getTable(): string
    {
        return $this->configuredTable(OffersModels::CODES, static::TABLE);
    }

    protected function initRelations(): void
    {
        parent::initRelations();

        $this->belongsTo('Offer', ['class' => get_class(OffersModels::offers()), 'fk' => 'offer_id']);
        $this->belongsTo('Redemption', ['class' => get_class(OffersModels::redemptions()), 'fk' => 'redemption_id']);
    }

    /** Callers must hold the lock of the offer. */
    public function lockNextFree(int $offerId): ?OfferCode
    {
        $query = $this->newQuery()->where('offer_id = ?', $offerId)->where('redemption_id IS NULL')->order(['id', 'asc']);

        return $this->findOneByQuery($query->lockForUpdate());
    }

    public function countForOffer(int $offerId): CodeCounts
    {
        $row = $this->newQuery()
            ->setCols('COUNT(*) AS total', 'COUNT(redemption_id) AS claimed')
            ->where('offer_id = ?', $offerId)
            ->execute()
            ->fetchResult();

        return new CodeCounts((int) $row['total'], (int) $row['claimed']);
    }

    /**
     * Adds the codes that the offer doesn't have yet.
     *
     * @param list<string> $codes
     * @return int How many codes were added.
     */
    public function addToOffer(int $offerId, array $codes, string $now): int
    {
        $existing = $this->newQuery()
            ->setCols('code')
            ->where('offer_id = ?', $offerId)
            ->where('code IN ?', $codes)
            ->execute()
            ->fetchResults();
        $new = array_diff($codes, array_column($existing, 'code'));
        if ($new === []) {
            return 0;
        }

        $query = $this->newInsertQuery();
        foreach ($new as $code) {
            $query->data(['offer_id' => $offerId, 'code' => $code, 'created_at' => $now, 'updated_at' => $now]);
        }
        $query->execute();

        return count($new);
    }

    /**
     * @param list<int> $ids
     * @return int How many codes were removed.
     */
    public function removeFree(int $offerId, array $ids): int
    {
        $where = [['offer_id = ?', $offerId], ['redemption_id IS NULL', null], ['id IN ?', $ids]];
        $count = $this->countByParams(['where' => $where]);
        $this->deleteByParams(['where' => $where]);

        return $count;
    }
}
