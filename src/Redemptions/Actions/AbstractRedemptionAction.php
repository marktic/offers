<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Actions;

use Bytic\Actions\Action;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Marktic\Offers\Offers\Models\Offer;
use Marktic\Offers\Offers\Types\LimitPeriod;
use Marktic\Offers\Partners\Models\Partner;
use Marktic\Offers\Redemptions\Exceptions\OfferNotFound;
use Marktic\Offers\Redemptions\Exceptions\OfferUnavailable;
use Marktic\Offers\Redemptions\Exceptions\RedemptionNotFound;
use Marktic\Offers\Redemptions\Models\Redemption;
use Marktic\Offers\Utility\OffersModels;
use Marktic\Offers\Utility\PackageConfig;
use Nip\Records\Collections\Collection;
use Nip\Records\Record;

abstract class AbstractRedemptionAction extends Action
{
    protected function transaction(callable $callback): mixed
    {
        return OffersModels::offers()->transaction($callback);
    }

    protected function lockOffer(int $offerId, ?Record $tenant = null): Offer
    {
        return OffersModels::offers()->lockById($offerId, $tenant) ?? throw new OfferNotFound('Offer not found.');
    }

    protected function lockPartner(int $partnerId, ?Record $tenant = null): Partner
    {
        $partner = OffersModels::partners()->lockById($partnerId, $tenant);
        if ($partner === null || !$partner->isActive()) {
            throw new OfferUnavailable('Offer partner is not active.');
        }

        return $partner;
    }

    /**
     * Counts the subject's claims in the current period. Callers that act on the
     * result must hold the offer lock and ask for current rows with $lock.
     */
    protected function claimAllowance(
        Offer $offer,
        string $subjectType,
        string $subjectId,
        bool $lock = false,
    ): ClaimAllowance {
        $period = LimitPeriod::tryFrom((string) $offer->limit_period);
        $now = new DateTimeImmutable('now');
        $timezone = PackageConfig::timezone();

        return new ClaimAllowance(
            $offer->redemption_limit_per_user,
            OffersModels::redemptions()->countForSubject(
                $offer->id,
                $subjectType,
                $subjectId,
                $period?->start($now, $timezone)->setTimezone(new DateTimeZone('UTC')),
                $lock,
            ),
            $period?->next($now, $timezone),
        );
    }

    protected function lockRedemption(int $offerId, int $redemptionId): Redemption
    {
        return OffersModels::redemptions()->lockForOffer($offerId, $redemptionId)
            ?? throw new RedemptionNotFound('Redemption not found.');
    }

    protected function findRedemptionForToken(string $tokenHash): Redemption
    {
        return OffersModels::redemptions()->findOneByTokenHash($tokenHash)
            ?? throw new RedemptionNotFound('Redemption not found.');
    }

    protected function assertSubject(string $subjectType, string $subjectId): void
    {
        if (
            trim($subjectType) === ''
            || trim($subjectId) === ''
            || trim($subjectType) !== $subjectType
            || trim($subjectId) !== $subjectId
            || strlen($subjectType) > 100
            || strlen($subjectId) > 191
        ) {
            throw new InvalidArgumentException('A valid host subject type and identifier are required.');
        }
    }

    protected function assertToken(string $token): string
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/i', $token)) {
            throw new RedemptionNotFound('Redemption not found.');
        }

        return hash('sha256', $token);
    }

    protected function assertTokenMatches(Redemption $redemption, string $tokenHash): void
    {
        if (!hash_equals((string) $redemption->token_hash, $tokenHash)) {
            throw new RedemptionNotFound('Redemption not found.');
        }
    }

    protected function assertOfferAvailable(Offer $offer): void
    {
        if (!$offer->isPublished()) {
            throw new OfferUnavailable('Offer is not published.');
        }
        if ($offer->isScheduled()) {
            throw new OfferUnavailable('Offer is not available yet.');
        }
        if ($offer->isExpired()) {
            throw new OfferUnavailable('Offer has expired.');
        }
    }

    protected function now(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
    }

    /** A copy for the caller, without the hash of the token. */
    protected function withoutToken(Redemption $redemption): Redemption
    {
        $data = $redemption->getAttributes();
        unset($data['token_hash']);

        return OffersModels::redemptions()->getNewRecordFromDB($data);
    }

    protected function assertPartnerInTenant(int $partnerId, ?string $tenantType, int|string|null $tenantId): void
    {
        if (count(OffersModels::partners()->findInTenant([$partnerId], $tenantType, $tenantId)) === 0) {
            throw new OfferNotFound('Offer partner not found.');
        }
    }

    /** @param list<int> $ids */
    protected function categoriesInTenant(array $ids, ?string $tenantType, int|string|null $tenantId): Collection
    {
        $categories = OffersModels::categories()->findInTenant($ids, $tenantType, $tenantId);
        if (count($categories) !== count($ids)) {
            throw new OfferNotFound('Offer category not found.');
        }

        return $categories;
    }

    protected function saveCategories(Offer $offer, Collection|array $categories): void
    {
        $relation = $offer->getRelation('Categories');
        $relation->setResults($categories);
        $relation->save();
    }

    /** A slug made from the name gets a number when it is taken; one chosen by the caller is refused. */
    protected function availableSlug(
        string $slug,
        bool $chosen,
        ?string $tenantType,
        int|string|null $tenantId,
        int $exceptId = 0,
    ): string {
        $offers = OffersModels::offers();
        $candidate = $slug;
        for ($suffix = 2; $offers->slugExists($candidate, $tenantType, $tenantId, $exceptId); ++$suffix) {
            if ($chosen) {
                throw new InvalidArgumentException('The offer slug is already in use.');
            }
            $candidate = rtrim(substr($slug, 0, 250 - strlen((string) $suffix)), '-') . '-' . $suffix;
        }

        return $candidate;
    }

    protected function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    /** @return ?string The period's value, or null for lifetime. */
    protected function limitPeriod(mixed $value, ?int $perUserLimit): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $period = is_string($value) ? LimitPeriod::tryFrom($value) : null;
        if ($period === null) {
            throw new InvalidArgumentException('limit_period must be month, year or null.');
        }
        if ($perUserLimit === null) {
            throw new InvalidArgumentException('limit_period needs a redemption_limit_per_user.');
        }

        return $period->value;
    }
}
