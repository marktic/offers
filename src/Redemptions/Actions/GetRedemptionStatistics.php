<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Actions;

use InvalidArgumentException;
use Marktic\Offers\Offers\Types\RedemptionStatus;
use Marktic\Offers\Utility\OffersModels;

class GetRedemptionStatistics extends AbstractRedemptionAction
{
    /** @return array{total: int, claimed: int, redeemed: int, cancelled: int, expired: int} */
    public function handle(int $offerId): array
    {
        if ($offerId < 1) {
            throw new InvalidArgumentException('Offer id must be positive.');
        }
        $counts = OffersModels::redemptions()->countByStatus($offerId);
        $statistics = ['total' => array_sum($counts)];
        foreach (RedemptionStatus::cases() as $status) {
            $statistics[$status->value] = $counts[$status->value] ?? 0;
        }

        return $statistics;
    }
}
