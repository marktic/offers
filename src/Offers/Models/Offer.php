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
use Marktic\Offers\Offers\Types\OfferType;
use Marktic\Offers\Redemptions\Eligibility\EligibilityPolicyInterface;
use Marktic\Offers\Redemptions\Eligibility\RedemptionSubjectInterface;

/**
 * @property int $id
 * @property string $uuid
 * @property int $partner_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $summary
 * @property string $type
 * @property string $status
 * @property string|null $code
 * @property string|null $url
 * @property string|null $discount_type
 * @property string|null $discount_value
 * @property string|null $currency
 * @property string|null $terms
 * @property string|null $valid_from
 * @property string|null $valid_until
 * @property int|null $max_claims
 * @property int|null $redemption_limit
 * @property int|null $redemption_limit_per_user
 * @property bool $featured
 * @property int $position
 * @property int $claimed_count
 * @property int $redeemed_count
 * @property string $eligibility JSON object describing the required host eligibility
 * @property string|null $metadata
 */
class Offer extends OffersRecord implements HasMedia
{
    use HasMediaTrait;

    public function registerMediaConversions(): void
    {
        $this->addMediaConversion('thumb')
            ->width(640)
            ->height(480)
            ->performOnCollections('covers', 'images');
    }

    public function isPublished(): bool
    {
        return $this->status === OfferStatus::Published->value;
    }

    public function isExpired(?DateTimeInterface $at = null): bool
    {
        return !empty($this->valid_until)
            && new DateTimeImmutable($this->valid_until, new DateTimeZone('UTC')) < $this->date($at);
    }

    public function isScheduled(?DateTimeInterface $at = null): bool
    {
        return !empty($this->valid_from)
            && new DateTimeImmutable($this->valid_from, new DateTimeZone('UTC')) > $this->date($at);
    }

    public function isActive(?DateTimeInterface $at = null): bool
    {
        return $this->isPublished() && !$this->isExpired($at) && !$this->isScheduled($at);
    }

    public function isAvailableAt(?DateTimeInterface $at = null): bool
    {
        return $this->isActive($at)
            && !$this->hasReachedClaimLimit()
            && !$this->hasReachedRedemptionLimit();
    }

    public function isAvailable(?DateTimeInterface $at = null): bool
    {
        return $this->isAvailableAt($at);
    }

    public function hasCode(): bool
    {
        return isset($this->code) && trim((string) $this->code) !== '';
    }

    public function hasReachedRedemptionLimit(): bool
    {
        $limit = $this->redemption_limit ?? null;

        return $limit !== null && (int) $this->redeemed_count >= (int) $limit;
    }

    public function hasReachedClaimLimit(): bool
    {
        return $this->max_claims !== null && (int) $this->claimed_count >= (int) $this->max_claims;
    }

    public function getRemainingRedemptions(): ?int
    {
        $limit = $this->redemption_limit ?? null;

        return $limit === null ? null : max(0, (int) $limit - (int) $this->redeemed_count);
    }

    public function canRedeem(mixed $subject = null): bool
    {
        if (!$this->isAvailable() || !$subject instanceof RedemptionSubjectInterface) {
            return false;
        }

        if ($this->getEligibilityRules() === [] || !function_exists('app')) {
            return false;
        }

        try {
            $policy = \app(EligibilityPolicyInterface::class);
        } catch (\Throwable) {
            return false;
        }

        return $policy instanceof EligibilityPolicyInterface
            && $policy->isEligible($this, $subject->getSubjectType(), $subject->getSubjectId());
    }

    public function getCoverUrl(): ?string
    {
        return $this->hasCover() ? $this->getCover()->getFullUrl('thumb') : null;
    }

    public function getGallery()
    {
        return $this->getMedia('images');
    }

    public function getTypeLabel(): string
    {
        return OfferType::label((string) $this->type);
    }

    public function getCallToActionLabel(): string
    {
        return OfferType::callToActionLabel((string) $this->type);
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

    private function date(?DateTimeInterface $at): DateTimeImmutable
    {
        return $at === null
            ? new DateTimeImmutable('now', new DateTimeZone('UTC'))
            : DateTimeImmutable::createFromInterface($at)->setTimezone(new DateTimeZone('UTC'));
    }
}
