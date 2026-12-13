<?php

declare(strict_types=1);

namespace Marktic\Offers\AbstractBase\Models\Tenancy;

trait HasTenantRepository
{
    protected function initTenantRelation(): void
    {
        $this->morphTo('Tenant', ['morphPrefix' => 'tenant', 'morphTypeField' => 'tenant']);
    }
}
