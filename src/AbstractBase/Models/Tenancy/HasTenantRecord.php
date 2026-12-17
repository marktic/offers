<?php

declare(strict_types=1);

namespace Marktic\Offers\AbstractBase\Models\Tenancy;

use Nip\Records\Record;

trait HasTenantRecord
{
    public int|string|null $tenant_id = null;
    public ?string $tenant = null;

    public function populateFromTenant(Record $record): static
    {
        $this->tenant_id = $record->id;
        $this->tenant = $record->getManager()->getMorphName();

        return $this;
    }
}
