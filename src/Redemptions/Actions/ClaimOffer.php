<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Actions;

use Marktic\Offers\Codes\Models\OfferCode;
use Marktic\Offers\Offers\Types\OfferType;
use Marktic\Offers\Offers\Types\RedemptionStatus;
use Marktic\Offers\Redemptions\Eligibility\DenyAllEligibilityPolicy;
use Marktic\Offers\Redemptions\Eligibility\EligibilityPolicyInterface;
use Marktic\Offers\Redemptions\Exceptions\ClaimLimitReached;
use Marktic\Offers\Redemptions\Exceptions\CodesExhausted;
use Marktic\Offers\Redemptions\Exceptions\EligibilityDenied;
use Marktic\Offers\Redemptions\Exceptions\RedemptionLimitReached;
use Marktic\Offers\Redemptions\Exceptions\RedemptionStateException;
use Marktic\Offers\Utility\OffersModels;
use Nip\Records\Record;

class ClaimOffer extends AbstractRedemptionAction
{
    private EligibilityPolicyInterface $eligibilityPolicy;

    public function __construct(?EligibilityPolicyInterface $eligibilityPolicy = null)
    {
        $this->eligibilityPolicy = $eligibilityPolicy ?? new DenyAllEligibilityPolicy();
    }

    public function handle(
        int $offerId,
        string $subjectType,
        string $subjectId,
        array $context = [],
        ?Record $tenant = null,
    ): ClaimReceipt {
        if ($offerId < 1) {
            throw new \InvalidArgumentException('offerId must be positive.');
        }
        $this->assertSubject($subjectType, $subjectId);

        return $this->transaction(function () use ($offerId, $subjectType, $subjectId, $context, $tenant): ClaimReceipt {
            // This locking read is the first database read in the transaction; limits come from its current row.
            $offer = $this->lockOffer($offerId, $tenant);
            $this->lockPartner($offer->partner_id, $tenant);
            $this->assertOfferAvailable($offer);

            if ($offer->getEligibilityRules() === []) {
                throw new EligibilityDenied('Offer eligibility is not configured.');
            }
            if (!$this->eligibilityPolicy->isEligible($offer, $subjectType, $subjectId, $context)) {
                throw new EligibilityDenied('Subject is not eligible for this offer.');
            }

            if ($offer->hasReachedClaimLimit()) {
                throw new ClaimLimitReached('Offer claim limit has been reached.');
            }
            if ($offer->hasReachedRedemptionLimit()) {
                throw new RedemptionLimitReached('Offer redemption limit has been reached.');
            }
            if (
                $offer->redemption_limit_per_user !== null
                && $this->claimAllowance($offer, $subjectType, $subjectId, true)->isUsedUp()
            ) {
                throw new RedemptionStateException('Subject redemption limit has been reached.');
            }
            $uniqueCode = $offer->type === OfferType::UniqueCode ? $this->nextFreeCode($offerId) : null;

            $now = $this->now();
            $token = bin2hex(random_bytes(32));
            $redemption = OffersModels::redemptions()->getNew();
            $redemption->fill([
                'uuid' => $this->uuid(),
                'offer_id' => $offerId,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'token_hash' => hash('sha256', $token),
                'code' => match ($offer->type) {
                    OfferType::DiscountCode => $offer->code,
                    OfferType::UniqueCode => $uniqueCode->code,
                    OfferType::Voucher => strtoupper(bin2hex(random_bytes(12))),
                    default => null,
                },
                'status' => RedemptionStatus::Claimed->value,
                'claimed_at' => $now,
                'redeemed_at' => null,
                'expires_at' => $offer->valid_until,
                'cancelled_at' => null,
                'metadata' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $redemption->insert();

            if ($uniqueCode !== null) {
                $uniqueCode->fill(['redemption_id' => $redemption->id, 'claimed_at' => $now, 'updated_at' => $now]);
                $uniqueCode->update();
            }

            // The offer is locked, so no other claim changes the counter meanwhile.
            $offer->fill(['claimed_count' => $offer->claimed_count + 1, 'updated_at' => $now]);
            $offer->update();

            return new ClaimReceipt($this->withoutToken($redemption), $token);
        });
    }

    private function nextFreeCode(int $offerId): OfferCode
    {
        return OffersModels::codes()->lockNextFree($offerId)
            ?? throw new CodesExhausted('All codes of this offer have been claimed.');
    }
}
