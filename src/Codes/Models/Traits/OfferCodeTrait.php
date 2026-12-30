<?php

declare(strict_types=1);

namespace Marktic\Offers\Codes\Models\Traits;

trait OfferCodeTrait
{
    /** Queries return every value as a string. */
    public function getCasts(): array
    {
        return $this->casts + [
            'id' => 'int',
            'offer_id' => 'int',
            'redemption_id' => 'int',
        ];
    }

    public function isClaimed(): bool
    {
        return $this->redemption_id !== null;
    }
}
