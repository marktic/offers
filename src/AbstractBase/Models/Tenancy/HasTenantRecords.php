<?php

declare(strict_types=1);

namespace Marktic\Offers\AbstractBase\Models\Tenancy;

use Nip\Records\Filters\Records\HasFiltersRecordsTrait;

trait HasTenantRecords
{
    use HasFiltersRecordsTrait;

    protected function generateFilterManagerDefaultClass(): string
    {
        return TenantFilterManager::class;
    }
}
