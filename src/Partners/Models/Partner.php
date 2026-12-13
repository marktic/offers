<?php

declare(strict_types=1);

namespace Marktic\Offers\Partners\Models;

use ByTIC\MediaLibrary\HasMedia\HasMediaTrait;
use ByTIC\MediaLibrary\HasMedia\Interfaces\HasMedia;
use Marktic\Offers\AbstractBase\Models\OffersRecord;
use Marktic\Offers\Partners\Types\PartnerStatus;

/**
 * @property int $id
 * @property string $uuid
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $website
 * @property string $status
 */
class Partner extends OffersRecord implements HasMedia
{
    use HasMediaTrait;

    public function registerMediaConversions(): void
    {
        $this->addMediaConversion('thumb')
            ->width(400)
            ->height(400)
            ->performOnCollections('logos');
    }

    public function isActive(): bool
    {
        return $this->status === PartnerStatus::Active->value;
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
