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

    public function isActive(): bool
    {
        return $this->status === PartnerStatus::Active->value;
    }

    public function getLogoUrl(): ?string
    {
        return $this->hasLogo() ? $this->getLogo()->getFullUrl() : null;
    }
}
