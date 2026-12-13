<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Models;

use Marktic\Offers\AbstractBase\Models\OffersRecord;
use Marktic\Offers\Offers\Models\Offer;

/**
 * @property int $id
 * @property string $uuid
 * @property int $offer_id
 * @property string $subject_type
 * @property string $subject_id
 * @property string $token_hash
 * @property string $status
 * @property string $claimed_at
 * @property string|null $redeemed_at
 * @property string|null $cancelled_at
 */
class Redemption extends OffersRecord
{
    public function getTokenHash(): ?string
    {
        return isset($this->token_hash) ? (string) $this->token_hash : null;
    }
}
