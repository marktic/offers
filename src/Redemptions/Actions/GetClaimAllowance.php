<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Actions;

use Marktic\Offers\Offers\Models\Offer;

/** How many claims a subject has left on an offer, to show before claiming. ClaimOffer enforces it. */
class GetClaimAllowance extends AbstractRedemptionAction
{
    public function handle(Offer $offer, string $subjectType, string $subjectId): ClaimAllowance
    {
        $this->assertSubject($subjectType, $subjectId);

        return $this->claimAllowance($offer->getAttributes(), $subjectType, $subjectId);
    }
}
