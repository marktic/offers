<?php

declare(strict_types=1);

namespace Marktic\Offers\Partners\Models;

use ByTIC\MediaLibrary\HasMedia\Interfaces\HasMedia;
use Marktic\Offers\AbstractBase\Models\OffersRecord;
use Marktic\Offers\Partners\Models\Traits\PartnerTrait;

/**
 * @property int $id
 * @property string $uuid
 * @property int|string|null $tenant_id
 * @property string|null $tenant
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $website
 * @property string $status
 */
class Partner extends OffersRecord implements HasMedia
{
    use PartnerTrait;
}
