<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Actions;

use Marktic\Offers\Offers\Types\RedemptionStatus;
use Marktic\Offers\Redemptions\Exceptions\RedemptionStateException;
use Marktic\Offers\Utility\OffersModels;
use mysqli;
use PDO;

class RedeemOffer extends AbstractRedemptionAction
{
    public function __construct(PDO|mysqli|null $connection = null)
    {
        parent::__construct($connection);
    }

    public function handle(string $token, string $subjectType, string $subjectId): \Marktic\Offers\Redemptions\Models\Redemption
    {
        $this->assertSubject($subjectType, $subjectId);
        $tokenHash = $this->assertToken($token);
        $reference = $this->findRedemptionForToken($tokenHash);

        return $this->transaction(function () use ($reference, $tokenHash, $subjectType, $subjectId) {
            $offer = $this->lockOffer($reference['offer_id']);
            $redemption = $this->lockRedemption($reference['offer_id'], $reference['id']);
            $this->assertTokenMatches($redemption, $tokenHash);
            if (
                $redemption['subject_type'] !== $subjectType
                || $redemption['subject_id'] !== $subjectId
            ) {
                throw new \Marktic\Offers\Redemptions\Exceptions\RedemptionNotFound('Redemption not found.');
            }
            if (
                $redemption['status'] === RedemptionStatus::Claimed->value
                && $redemption['expires_at'] !== null
                && new \DateTimeImmutable($redemption['expires_at'], new \DateTimeZone('UTC'))
                    < new \DateTimeImmutable('now', new \DateTimeZone('UTC'))
            ) {
                $now = $this->now();
                $redemptionsTable = $this->table(
                    OffersModels::REDEMPTIONS,
                    \Marktic\Offers\Redemptions\Models\Redemptions::TABLE,
                );
                $this->database()->execute(
                    'UPDATE ' . $redemptionsTable . ' SET status = ?, updated_at = ? WHERE id = ?',
                    [RedemptionStatus::Expired->value, $now, $reference['id']],
                );
                $redemption['status'] = RedemptionStatus::Expired->value;
                $redemption['updated_at'] = $now;
                if ((int) $offer['claimed_count'] < 1) {
                    throw new RedemptionStateException('Offer claim counter is inconsistent.');
                }
                $offersTable = $this->table(OffersModels::OFFERS, \Marktic\Offers\Offers\Models\Offers::TABLE);
                $this->database()->execute(
                    'UPDATE ' . $offersTable . ' SET claimed_count = claimed_count - 1, updated_at = ? WHERE id = ?',
                    [$now, $reference['offer_id']],
                );

                return $this->hydrateRedemption($redemption);
            }
            $this->lockPartner((int) $offer['partner_id']);
            $this->assertOfferAvailable($offer);
            if ($redemption['status'] !== RedemptionStatus::Claimed->value) {
                throw new RedemptionStateException('Only a claimed redemption can be redeemed.');
            }
            if (
                $offer['redemption_limit'] !== null
                && (int) $offer['redeemed_count'] >= (int) $offer['redemption_limit']
            ) {
                throw new \Marktic\Offers\Redemptions\Exceptions\RedemptionLimitReached(
                    'Offer redemption limit has been reached.',
                );
            }

            $now = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s');
            $redemptionsTable = $this->table(
                OffersModels::REDEMPTIONS,
                \Marktic\Offers\Redemptions\Models\Redemptions::TABLE,
            );
            $offersTable = $this->table(OffersModels::OFFERS, \Marktic\Offers\Offers\Models\Offers::TABLE);
            $this->database()->execute(
                'UPDATE ' . $redemptionsTable . ' SET status = ?, redeemed_at = ?, updated_at = ? WHERE id = ?',
                [RedemptionStatus::Redeemed->value, $now, $now, $reference['id']],
            );
            $this->database()->execute(
                'UPDATE ' . $offersTable . ' SET redeemed_count = redeemed_count + 1, updated_at = ? WHERE id = ?',
                [$now, $reference['offer_id']],
            );
            $redemption['status'] = RedemptionStatus::Redeemed->value;
            $redemption['redeemed_at'] = $now;
            $redemption['updated_at'] = $now;

            return $this->hydrateRedemption($redemption);
        });
    }
}
