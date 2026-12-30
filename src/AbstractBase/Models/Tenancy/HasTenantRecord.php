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
        // set() also writes the record attributes; assigning the declared properties alone is never persisted.
        $this->set('tenant_id', $record->id);
        $this->set('tenant', $record->getManager()->getMorphName());

        return $this;
    }
}
