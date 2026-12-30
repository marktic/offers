<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Actions;

use Marktic\Offers\Offers\Models\Offer;
use Marktic\Offers\Offers\Types\OfferType;
use Marktic\Offers\Offers\Types\RedemptionStatus;
use Marktic\Offers\Redemptions\Eligibility\DenyAllEligibilityPolicy;
use Marktic\Offers\Redemptions\Eligibility\EligibilityPolicyInterface;
use Marktic\Offers\Redemptions\Exceptions\ClaimLimitReached;
use Marktic\Offers\Redemptions\Exceptions\CodesExhausted;
use Marktic\Offers\Redemptions\Exceptions\EligibilityDenied;
use Marktic\Offers\Redemptions\Exceptions\RedemptionStateException;
use Marktic\Offers\Utility\OffersModels;
use Nip\Records\Record;
use mysqli;
use PDO;

class ClaimOffer extends AbstractRedemptionAction
{
    private EligibilityPolicyInterface $eligibilityPolicy;

    public function __construct(
        PDO|mysqli|null $connection = null,
        ?EligibilityPolicyInterface $eligibilityPolicy = null,
    ) {
        parent::__construct($connection);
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
            $this->lockPartner((int) $offer['partner_id'], $tenant);
            $this->assertOfferAvailable($offer);

            $eligibility = json_decode((string) ($offer['eligibility'] ?? ''), true);
            if (!is_array($eligibility) || $eligibility === []) {
                throw new EligibilityDenied('Offer eligibility is not configured.');
            }

            $offerRecord = $this->hydrateOffer($offer);
            if (!$this->eligibilityPolicy->isEligible($offerRecord, $subjectType, $subjectId, $context)) {
                throw new EligibilityDenied('Subject is not eligible for this offer.');
            }

            if (
                $offer['max_claims'] !== null
                && (int) $offer['claimed_count'] >= (int) $offer['max_claims']
            ) {
                throw new ClaimLimitReached('Offer claim limit has been reached.');
            }
            if (
                $offer['redemption_limit'] !== null
                && (int) $offer['redeemed_count'] >= (int) $offer['redemption_limit']
            ) {
                throw new \Marktic\Offers\Redemptions\Exceptions\RedemptionLimitReached(
                    'Offer redemption limit has been reached.',
                );
            }

            $redemptionsTable = $this->table(
                OffersModels::REDEMPTIONS,
                \Marktic\Offers\Redemptions\Models\Redemptions::TABLE,
            );
            if (
                $offer['redemption_limit_per_user'] !== null
                && $this->claimAllowance($offer, $subjectType, $subjectId, true)->isUsedUp()
            ) {
                throw new RedemptionStateException('Subject redemption limit has been reached.');
            }
            $uniqueCode = $offer['type'] === OfferType::UniqueCode ? $this->nextFreeCode($offerId) : null;

            $now = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s');
            $token = bin2hex(random_bytes(32));
            $assignedCode = match ($offer['type']) {
                OfferType::DiscountCode => $offer['code'],
                OfferType::UniqueCode => $uniqueCode['code'],
                OfferType::Voucher => strtoupper(bin2hex(random_bytes(12))),
                default => null,
            };
            $redemptionData = [
                'uuid' => $this->uuid(),
                'offer_id' => $offerId,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'token_hash' => hash('sha256', $token),
                'code' => $assignedCode,
                'status' => RedemptionStatus::Claimed->value,
                'claimed_at' => $now,
                'redeemed_at' => null,
                'expires_at' => $offer['valid_until'],
                'cancelled_at' => null,
                'metadata' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $columns = array_keys($redemptionData);
            $sql = 'INSERT INTO ' . $redemptionsTable . ' (' . implode(', ', $columns) . ') VALUES ('
                . implode(', ', array_fill(0, count($columns), '?')) . ')';
            $this->database()->execute($sql, array_values($redemptionData));
            $redemptionId = (int) $this->database()->lastInsertId();
            if ($uniqueCode !== null) {
                $this->database()->execute(
                    'UPDATE ' . $this->codesTable() . ' SET redemption_id = ?, claimed_at = ?, updated_at = ? WHERE id = ?',
                    [$redemptionId, $now, $now, $uniqueCode['id']],
                );
            }

            $offersTable = $this->table(OffersModels::OFFERS, \Marktic\Offers\Offers\Models\Offers::TABLE);
            $this->database()->execute(
                'UPDATE ' . $offersTable . ' SET claimed_count = claimed_count + 1, updated_at = ? WHERE id = ?',
                [$now, $offerId],
            );

            $redemptionData['id'] = $redemptionId;
            unset($redemptionData['token_hash']);

            return new ClaimReceipt($this->hydrateRedemption($redemptionData), $token);
        });
    }

    /** @return array{id: int|string, code: string} */
    private function nextFreeCode(int $offerId): array
    {
        $sql = 'SELECT id, code FROM ' . $this->codesTable()
            . ' WHERE offer_id = ? AND redemption_id IS NULL ORDER BY id LIMIT 1';
        if ($this->driver() !== 'sqlite') {
            $sql .= ' FOR UPDATE';
        }
        $code = $this->database()->fetchOne($sql, [$offerId]);
        if ($code === false) {
            throw new CodesExhausted('All codes of this offer have been claimed.');
        }

        return $code;
    }
}
