<?php

declare(strict_types=1);

namespace Marktic\Offers\Offers\Models;

use ByTIC\MediaLibrary\HasMedia\HasMediaTrait;
use ByTIC\MediaLibrary\HasMedia\Interfaces\HasMedia;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Marktic\Offers\AbstractBase\Models\OffersRecord;
use Marktic\Offers\Offers\Types\OfferStatus;

/**
 * @property int $id
 * @property string $uuid
 * @property int $partner_id
 * @property string $name
 * @property string|null $description
 * @property string $type
 * @property string $status
 * @property string|null $starts_at
 * @property string|null $ends_at
 * @property int|null $max_claims
 * @property int|null $max_redemptions
 * @property int|null $redemption_limit_per_user
 * @property int $claimed_count
 * @property int $redeemed_count
 * @property string $eligibility JSON object describing the required host eligibility
 * @property string|null $metadata
 */
class Offer extends OffersRecord implements HasMedia
{
    use HasMediaTrait;

    public function isPublished(): bool
    {
        return $this->status === OfferStatus::Published->value;
    }

    public function isAvailableAt(?DateTimeInterface $at = null): bool
    {
        if (!$this->isPublished()) {
            return false;
        }

        $at = $at === null
            ? new DateTimeImmutable('now', new DateTimeZone('UTC'))
            : DateTimeImmutable::createFromInterface($at)->setTimezone(new DateTimeZone('UTC'));
        if (!empty($this->starts_at) && new DateTimeImmutable($this->starts_at, new DateTimeZone('UTC')) > $at) {
            return false;
        }
        if (!empty($this->ends_at) && new DateTimeImmutable($this->ends_at, new DateTimeZone('UTC')) < $at) {
            return false;
        }

        return true;
    }

    public function getCoverUrl(): ?string
    {
        return $this->hasCover() ? $this->getCover()->getFullUrl() : null;
    }

    public function getEligibilityRules(): array
    {
        $eligibility = $this->eligibility;
        if (is_array($eligibility)) {
            return $eligibility;
        }

        if (!is_string($eligibility) || $eligibility === '') {
            return [];
        }

        $decoded = json_decode($eligibility, true);

        return is_array($decoded) ? $decoded : [];
    }

    public function getMetadataValues(): array
    {
        $metadata = $this->metadata;
        if (is_array($metadata)) {
            return $metadata;
        }

        if (!is_string($metadata) || $metadata === '') {
            return [];
        }

        $decoded = json_decode($metadata, true);

        return is_array($decoded) ? $decoded : [];
    }
}
