<?php

declare(strict_types=1);

namespace Marktic\Offers\Categories\Models\Traits;

use Marktic\Offers\Partners\Types\PartnerStatus;

trait CategoryTrait
{
    public function isActive(): bool
    {
        return ($this->status ?? PartnerStatus::Active->value) === PartnerStatus::Active->value;
    }
}
