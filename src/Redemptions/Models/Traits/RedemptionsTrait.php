<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Models\Traits;

use DateTimeInterface;
use Marktic\Offers\Offers\Types\RedemptionStatus;
use Marktic\Offers\Redemptions\Models\Redemption;
use Marktic\Offers\Utility\OffersModels;

trait RedemptionsTrait
{
    public const TABLE = 'mkt_offers_redemptions';
    public const CONTROLLER = 'mkt_offers-redemptions';

    public function getTable(): string
    {
        return $this->configuredTable('redemptions', static::TABLE);
    }

    protected function initRelations(): void
    {
        parent::initRelations();

        $this->belongsTo('Offer', ['class' => get_class(OffersModels::offers()), 'fk' => 'offer_id']);
    }

    public function findOneByTokenHash(string $tokenHash): ?Redemption
    {
        return $this->findOneByQuery($this->newQuery()->where('token_hash = ?', $tokenHash));
    }

    public function lockForOffer(int $offerId, int $id): ?Redemption
    {
        return $this->findOneByQuery(
            $this->newQuery()->where('offer_id = ?', $offerId)->where('id = ?', $id)->lockForUpdate(),
        );
    }

    /** Whether anyone ever claimed the offer. Callers must hold the lock of the offer. */
    public function lockHistory(int $offerId): bool
    {
        return $this->countByQuery($this->newQuery()->where('offer_id = ?', $offerId)->lockForUpdate()) > 0;
    }

    /**
     * Counts the claims of a subject that use up its limit. With $lock the
     * count includes claims saved since the transaction started.
     */
    public function countForSubject(
        int $offerId,
        string $subjectType,
        string $subjectId,
        ?DateTimeInterface $since = null,
        bool $lock = false,
    ): int {
        $query = $this->newQuery()
            ->where('offer_id = ?', $offerId)
            ->where('subject_type = ?', $subjectType)
            ->where('subject_id = ?', $subjectId)
            ->where('status IN ?', [RedemptionStatus::Claimed->value, RedemptionStatus::Redeemed->value]);
        if ($since !== null) {
            $query->where('claimed_at >= ?', $since->format('Y-m-d H:i:s'));
        }

        return $this->countByQuery($lock ? $query->lockForUpdate() : $query);
    }

    /** @return array<string, int> */
    public function countByStatus(int $offerId): array
    {
        $rows = $this->newQuery()
            ->setCols('status', 'COUNT(*) AS total')
            ->where('offer_id = ?', $offerId)
            ->group('status')
            ->execute()
            ->fetchResults();

        return array_map('intval', array_column($rows, 'total', 'status'));
    }
}
