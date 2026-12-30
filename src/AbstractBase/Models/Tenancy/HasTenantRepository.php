<?php

declare(strict_types=1);

namespace Marktic\Offers\AbstractBase\Models\Tenancy;

use Marktic\Offers\AbstractBase\Queries\SelectQuery;
use Nip\Records\Collections\Collection;
use Nip\Records\Record;

trait HasTenantRepository
{
    protected function initTenantRelation(): void
    {
        $this->morphTo('Tenant', ['morphPrefix' => 'tenant', 'morphTypeField' => 'tenant']);
    }

    /** Records of the tenant, or the ones without a tenant when both values are null. */
    public function newTenantQuery(?string $tenantType, int|string|null $tenantId): SelectQuery
    {
        $query = $this->newQuery();
        if ($tenantType === null && $tenantId === null) {
            return $query->where('tenant IS NULL')->where('tenant_id IS NULL');
        }

        return $query->where('tenant = ?', $tenantType)->where('tenant_id = ?', $tenantId);
    }

    /** Locks the current row. Without a tenant, the record of any tenant is found. */
    public function lockById(int $id, ?Record $tenant = null): ?Record
    {
        $query = $tenant === null
            ? $this->newQuery()
            : $this->newTenantQuery($tenant->getManager()->getMorphName(), $tenant->id);

        return $this->findOneByQuery($query->where('id = ?', $id)->lockForUpdate());
    }

    /** @param list<int> $ids */
    public function findInTenant(array $ids, ?string $tenantType, int|string|null $tenantId): Collection
    {
        return $this->findByQuery($this->newTenantQuery($tenantType, $tenantId)->where('id IN ?', $ids));
    }

    public function slugExists(
        string $slug,
        ?string $tenantType,
        int|string|null $tenantId,
        int $exceptId = 0,
    ): bool {
        return $this->countByQuery(
            $this->newTenantQuery($tenantType, $tenantId)->where('slug = ?', $slug)->where('id <> ?', $exceptId),
        ) > 0;
    }
}
