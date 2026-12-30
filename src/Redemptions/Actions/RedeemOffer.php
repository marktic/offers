<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Actions;

use Marktic\Offers\Offers\Models\Offer;
use Marktic\Offers\Offers\Types\RedemptionStatus;
use Marktic\Offers\Redemptions\Exceptions\RedemptionLimitReached;
use Marktic\Offers\Redemptions\Exceptions\RedemptionNotFound;
use Marktic\Offers\Redemptions\Exceptions\RedemptionStateException;
use Marktic\Offers\Redemptions\Models\Redemption;

class RedeemOffer extends AbstractRedemptionAction
{
    public function handle(string $token, string $subjectType, string $subjectId): Redemption
    {
        $this->assertSubject($subjectType, $subjectId);
        $tokenHash = $this->assertToken($token);
        $found = $this->findRedemptionForToken($tokenHash);

        return $this->transaction(function () use ($found, $tokenHash, $subjectType, $subjectId): Redemption {
            $offer = $this->lockOffer($found->offer_id);
            $redemption = $this->lockRedemption($found->offer_id, $found->id);
            $this->assertTokenMatches($redemption, $tokenHash);
            if ($redemption->subject_type !== $subjectType || $redemption->subject_id !== $subjectId) {
                throw new RedemptionNotFound('Redemption not found.');
            }
            if ($redemption->isClaimed() && $redemption->isExpired()) {
                return $this->withoutToken($this->expire($redemption, $offer));
            }
            $this->lockPartner($offer->partner_id);
            $this->assertOfferAvailable($offer);
            if (!$redemption->isClaimed()) {
                throw new RedemptionStateException('Only a claimed redemption can be redeemed.');
            }
            if ($offer->hasReachedRedemptionLimit()) {
                throw new RedemptionLimitReached('Offer redemption limit has been reached.');
            }

            $now = $this->now();
            $redemption->fill([
                'status' => RedemptionStatus::Redeemed->value,
                'redeemed_at' => $now,
                'updated_at' => $now,
            ]);
            $redemption->update();
            $offer->fill(['redeemed_count' => $offer->redeemed_count + 1, 'updated_at' => $now]);
            $offer->update();

            return $this->withoutToken($redemption);
        });
    }

    private function expire(Redemption $redemption, Offer $offer): Redemption
    {
        if ($offer->claimed_count < 1) {
            throw new RedemptionStateException('Offer claim counter is inconsistent.');
        }

        $now = $this->now();
        $redemption->fill(['status' => RedemptionStatus::Expired->value, 'updated_at' => $now]);
        $redemption->update();
        $offer->fill(['claimed_count' => $offer->claimed_count - 1, 'updated_at' => $now]);
        $offer->update();

        return $redemption;
    }
}
