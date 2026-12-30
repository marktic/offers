<?php

declare(strict_types=1);

namespace Marktic\Offers\Codes\Models;

use Marktic\Offers\AbstractBase\Models\OffersRecord;
use Marktic\Offers\Codes\Models\Traits\OfferCodeTrait;

/**
 * @property int $id
 * @property int $offer_id
 * @property string $code
 * @property int|null $redemption_id
 * @property string|null $claimed_at
 */
class OfferCode extends OffersRecord
{
    use OfferCodeTrait;
}
