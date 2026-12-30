<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Models\Traits;

use DateTimeImmutable;
use DateTimeZone;
use Marktic\Offers\Offers\Types\RedemptionStatus;

trait RedemptionTrait
{
    /** Queries return every value as a string. */
    public function getCasts(): array
    {
        return $this->casts + [
            'id' => 'int',
            'offer_id' => 'int',
        ];
    }

    public function isClaimed(): bool
    {
        return $this->status === RedemptionStatus::Claimed->value;
    }

    /** Whether the time to use the claim has passed, also when its status wasn't updated yet. */
    public function isExpired(): bool
    {
        $utc = new DateTimeZone('UTC');

        return !empty($this->expires_at)
            && new DateTimeImmutable($this->expires_at, $utc) < new DateTimeImmutable('now', $utc);
    }
}
