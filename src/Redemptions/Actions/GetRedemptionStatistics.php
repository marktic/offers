<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Actions;

use InvalidArgumentException;
use Marktic\Offers\Utility\OffersModels;

class GetRedemptionStatistics extends AbstractRedemptionAction
{
    /** @return array{total: int, claimed: int, redeemed: int, cancelled: int, expired: int} */
    public function handle(int $offerId): array
    {
        if ($offerId < 1) {
            throw new InvalidArgumentException('Offer id must be positive.');
        }
        $table = $this->table(
            OffersModels::REDEMPTIONS,
            \Marktic\Offers\Redemptions\Models\Redemptions::TABLE,
        );
        $row = $this->database()->fetchOne(
            "SELECT COUNT(*) AS total, "
            . "SUM(CASE WHEN status = 'claimed' THEN 1 ELSE 0 END) AS claimed, "
            . "SUM(CASE WHEN status = 'redeemed' THEN 1 ELSE 0 END) AS redeemed, "
            . "SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled, "
            . "SUM(CASE WHEN status = 'expired' THEN 1 ELSE 0 END) AS expired "
            . 'FROM ' . $table . ' WHERE offer_id = ?',
            [$offerId],
        );

        return array_map(
            static fn (mixed $value): int => (int) $value,
            $row ?: ['total' => 0, 'claimed' => 0, 'redeemed' => 0, 'cancelled' => 0, 'expired' => 0],
        );
    }
}
