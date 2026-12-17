<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Eligibility;

use Marktic\Offers\Offers\Models\Offer;

interface EligibilityPolicyInterface
{
    public function isEligible(
        Offer $offer,
        string $subjectType,
        string $subjectId,
        array $context = [],
    ): bool;
}
