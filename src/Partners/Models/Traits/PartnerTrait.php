<?php

declare(strict_types=1);

namespace Marktic\Offers\Partners\Models\Traits;

use ByTIC\MediaLibrary\HasMedia\HasMediaTrait;
use Marktic\Offers\AbstractBase\Models\CatalogRecordFactory;
use Marktic\Offers\AbstractBase\Models\Tenancy\HasTenantRecord;
use Marktic\Offers\Utility\OffersModels;
use Nip\Records\Record;

trait PartnerTrait
{
    use HasMediaTrait;
    use HasTenantRecord;

    public static function create(array $attributes): static
    {
        return CatalogRecordFactory::create(OffersModels::partners(), $attributes, true);
    }

    public function delete(?Record $tenant = null): void
    {
        CatalogRecordFactory::delete($this, $tenant);
    }

    public function registerMediaConversions(): void
    {
        $this->addMediaConversion('thumb')
            ->width(400)
            ->height(400)
            ->performOnCollections('logos');
    }

    public function isActive(): bool
    {
        return $this->status === \Marktic\Offers\Partners\Types\PartnerStatus::Active->value;
    }

    public function getLogoUrl(): ?string
    {
        if ($this->hasLogo()) {
            return $this->getLogo()->getFullUrl('thumb');
        }

        $metadata = $this->metadata;
        if (is_string($metadata)) {
            $metadata = json_decode($metadata, true);
        }

        return is_array($metadata) && is_string($metadata['logo'] ?? null)
            ? $metadata['logo']
            : null;
    }
}
