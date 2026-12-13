<?php

declare(strict_types=1);

namespace Marktic\Offers\Categories\Models\Traits;

use Marktic\Offers\Partners\Types\PartnerStatus;
use Marktic\Offers\AbstractBase\Models\Tenancy\HasTenantRecord;

trait CategoryTrait
{
    use HasTenantRecord;

    public function isActive(): bool
    {
        return ($this->status ?? PartnerStatus::Active->value) === PartnerStatus::Active->value;
    }
}
