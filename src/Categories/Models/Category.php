<?php

declare(strict_types=1);

namespace Marktic\Offers\Categories\Models;

use Marktic\Offers\AbstractBase\Models\OffersRecord;
use Marktic\Offers\Partners\Types\PartnerStatus;

/**
 * @property int $id
 * @property string $uuid
 * @property string $name
 * @property string $slug
 * @property string|null $description
 */
class Category extends OffersRecord
{
    public function isActive(): bool
    {
        return ($this->status ?? PartnerStatus::Active->value) === PartnerStatus::Active->value;
    }
}
