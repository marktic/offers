<?php

declare(strict_types=1);

namespace Marktic\Offers\Offers\Models;

use ByTIC\MediaLibrary\HasMedia\Interfaces\HasMedia;
use Marktic\Offers\AbstractBase\Models\OffersRecord;
use Marktic\Offers\Offers\Models\Traits\OfferTrait;

/**
 * @property int $id
 * @property string $uuid
 * @property int|string|null $tenant_id
 * @property string|null $tenant
 * @property int $partner_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $summary
 * @property string $type
 * @property string $status
 * @property string|null $code
 * @property string|null $url
 * @property string|null $discount_type
 * @property string|null $discount_value
 * @property string|null $currency
 * @property string|null $terms
 * @property string|null $valid_from
 * @property string|null $valid_until
 * @property int|null $max_claims
 * @property int|null $redemption_limit
 * @property int|null $redemption_limit_per_user claims allowed per subject in each limit_period
 * @property string|null $limit_period month or year; null counts all claims
 * @property bool $featured
 * @property int $position
 * @property int $claimed_count
 * @property int $redeemed_count
 * @property string $eligibility JSON object describing the required host eligibility
 * @property string|null $metadata
 */
class Offer extends OffersRecord implements HasMedia
{
    use OfferTrait;
}
