<?php

declare(strict_types=1);

namespace Marktic\Offers\Codes\Models\Traits;

trait OfferCodeTrait
{
    public function isClaimed(): bool
    {
        return $this->redemption_id !== null;
    }
}
