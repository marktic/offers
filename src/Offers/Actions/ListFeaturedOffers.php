<?php

declare(strict_types=1);

namespace Marktic\Offers\Offers\Actions;

use Marktic\Offers\Redemptions\Actions\AbstractRedemptionAction;

class ListFeaturedOffers extends AbstractRedemptionAction
{
    public function handle(int $limit = 8): array
    {
        if ($limit < 1 || $limit > 100) {
            throw new \InvalidArgumentException('Featured offer limit must be between 1 and 100.');
        }

        return (new ListAvailableOffers($this->connection))->handle(['featured' => true, 'per_page' => $limit]);
    }
}
