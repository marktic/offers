<?php

declare(strict_types=1);

namespace Marktic\Offers\Categories\Models\Traits;

use Marktic\Offers\AbstractBase\Models\CatalogRecordFactory;
use Marktic\Offers\Partners\Types\PartnerStatus;
use Marktic\Offers\AbstractBase\Models\Tenancy\HasTenantRecord;
use Marktic\Offers\Utility\OffersModels;
use Nip\Records\Record;

trait CategoryTrait
{
    use HasTenantRecord;

    public static function create(array $attributes): static
    {
        return CatalogRecordFactory::create(OffersModels::categories(), $attributes, false);
    }

    public function delete(?Record $tenant = null): void
    {
        CatalogRecordFactory::delete($this, $tenant);
    }

    public function isActive(): bool
    {
        return ($this->status ?? PartnerStatus::Active->value) === PartnerStatus::Active->value;
    }
}
