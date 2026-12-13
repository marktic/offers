<?php

declare(strict_types=1);

namespace Marktic\Offers\AbstractBase\Models\Tenancy;

use Nip\Database\Query\Select as SelectQuery;
use Nip\Records\Filters\AbstractFilter;
use Nip\Records\Record;

class TenantFilter extends AbstractFilter
{
    public const NAME = 'tenant';

    public function initName(): void
    {
        $this->setName(self::NAME);
    }

    public function filterQuery($query)
    {
        $tenant = $this->getValue();
        if (!$tenant instanceof Record) {
            return $query;
        }

        $query->where('tenant = ?', $tenant->getManager()->getMorphName());
        $query->where('tenant_id = ?', $tenant->id);

        return $query;
    }

    public function isValidRequestValue($value): bool
    {
        return $value instanceof Record;
    }

    public function cleanRequestValue($value): ?Record
    {
        return $value instanceof Record ? $value : null;
    }
}
