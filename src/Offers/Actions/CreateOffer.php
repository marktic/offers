<?php

declare(strict_types=1);

namespace Marktic\Offers\Offers\Actions;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;
use Marktic\Offers\Offers\Models\Offer;
use Marktic\Offers\Offers\Types\OfferStatus;
use Marktic\Offers\Offers\Types\OfferType;
use Marktic\Offers\Redemptions\Actions\AbstractRedemptionAction;
use Marktic\Offers\Redemptions\Exceptions\OfferNotFound;
use Marktic\Offers\Utility\OffersModels;
use Nip\Records\Record;
use RuntimeException;

class CreateOffer extends AbstractRedemptionAction
{
    public function handle(array $attributes): Offer
    {
        $allowed = [
            'tenant',
            'partner_id',
            'name',
            'slug',
            'description',
            'summary',
            'type',
            'status',
            'code',
            'url',
            'discount_type',
            'discount_value',
            'currency',
            'terms',
            'valid_from',
            'valid_until',
            'max_claims',
            'redemption_limit',
            'redemption_limit_per_user',
            'limit_period',
            'featured',
            'position',
            'eligibility',
            'metadata',
            'category_ids',
        ];
        $unknown = array_diff(array_keys($attributes), $allowed);
        if ($unknown !== []) {
            throw new InvalidArgumentException('Unsupported offer attributes: ' . implode(', ', $unknown));
        }

        $partnerId = filter_var($attributes['partner_id'] ?? null, FILTER_VALIDATE_INT);
        $name = trim((string) ($attributes['name'] ?? ''));
        if ($partnerId === false || $partnerId < 1 || $name === '' || strlen($name) > 255) {
            throw new InvalidArgumentException('A valid partner_id and offer name are required.');
        }

        $type = OfferType::assertSupported((string) ($attributes['type'] ?? OfferType::DiscountCode));
        $status = OfferStatus::from((string) ($attributes['status'] ?? OfferStatus::Draft->value));
        OfferType::validateAttributes($type, $attributes + ['status' => $status->value]);
        $eligibility = $attributes['eligibility'] ?? [];
        $metadata = $attributes['metadata'] ?? [];
        if (!is_array($eligibility) || !is_array($metadata)) {
            throw new InvalidArgumentException('eligibility and metadata must be JSON objects.');
        }

        $maxClaims = $this->optionalLimit($attributes['max_claims'] ?? null, 'max_claims');
        $redemptionLimit = $this->optionalLimit($attributes['redemption_limit'] ?? null, 'redemption_limit');
        $perUserLimit = $this->optionalLimit(
            $attributes['redemption_limit_per_user'] ?? null,
            'redemption_limit_per_user',
        );
        if ($perUserLimit === 0) {
            throw new InvalidArgumentException('redemption_limit_per_user must be positive or null.');
        }
        $limitPeriod = $this->limitPeriod($attributes['limit_period'] ?? null, $perUserLimit);
        $validFrom = $this->formatDate($attributes['valid_from'] ?? null);
        $validUntil = $this->formatDate($attributes['valid_until'] ?? null);
        if ($validFrom !== null && $validUntil !== null && $validFrom >= $validUntil) {
            throw new InvalidArgumentException('valid_until must be later than valid_from.');
        }
        $categoryIds = $this->categoryIds($attributes['category_ids'] ?? []);
        $tenant = $attributes['tenant'] ?? null;
        if (
            $tenant !== null
            && (
                !$tenant instanceof Record
                || !is_int($tenant->id) && !(is_string($tenant->id) && ctype_digit($tenant->id))
                || (int) $tenant->id < 1
            )
        ) {
            throw new InvalidArgumentException('tenant must be a host record.');
        }
        $slug = $this->slug((string) ($attributes['slug'] ?? $name));
        $discountType = $attributes['discount_type'] ?? null;
        if ($discountType !== null && !in_array($discountType, ['percentage', 'fixed'], true)) {
            throw new InvalidArgumentException('discount_type must be percentage or fixed.');
        }
        $discountValue = $attributes['discount_value'] ?? null;
        if ($discountValue !== null && (!is_numeric($discountValue) || (float) $discountValue < 0)) {
            throw new InvalidArgumentException('discount_value must be a non-negative number.');
        }
        $currency = $attributes['currency'] ?? null;
        if ($currency !== null && !preg_match('/\A[A-Z]{3}\z/', (string) $currency)) {
            throw new InvalidArgumentException('currency must be a three-letter uppercase ISO code.');
        }
        if (($attributes['url'] ?? null) !== null) {
            $scheme = is_string($attributes['url']) ? parse_url($attributes['url'], PHP_URL_SCHEME) : null;
            if (
                !is_string($attributes['url'])
                || filter_var($attributes['url'], FILTER_VALIDATE_URL) === false
                || !in_array(strtolower((string) $scheme), ['http', 'https'], true)
            ) {
                throw new InvalidArgumentException('url must be an HTTP or HTTPS URL.');
            }
        }
        $featured = filter_var($attributes['featured'] ?? false, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($featured === null) {
            throw new InvalidArgumentException('featured must be a boolean value.');
        }
        $position = filter_var($attributes['position'] ?? 0, FILTER_VALIDATE_INT);
        if ($position === false) {
            throw new InvalidArgumentException('position must be an integer.');
        }

        return $this->transaction(function () use (
            $partnerId,
            $name,
            $attributes,
            $type,
            $status,
            $eligibility,
            $metadata,
            $maxClaims,
            $redemptionLimit,
            $perUserLimit,
            $limitPeriod,
            $validFrom,
            $validUntil,
            $categoryIds,
            $tenant,
            $slug,
            $discountType,
            $discountValue,
            $currency,
            $featured,
            $position,
        ): Offer {
            $partnersTable = $this->table(OffersModels::PARTNERS, \Marktic\Offers\Partners\Models\Partners::TABLE);
            $partnerSql = 'SELECT id FROM ' . $partnersTable . ' WHERE id = ?';
            $partnerParameters = [$partnerId];
            if ($tenant !== null) {
                $partnerSql .= ' AND tenant = ? AND tenant_id = ?';
                $partnerParameters[] = $tenant->getManager()->getMorphName();
                $partnerParameters[] = $tenant->id;
            } else {
                $partnerSql .= ' AND tenant IS NULL AND tenant_id IS NULL';
            }
            $partner = $this->database()->fetchOne(
                $partnerSql,
                $partnerParameters,
            );
            if ($partner === false) {
                throw new OfferNotFound('Offer partner not found.');
            }
            $this->assertCategoriesBelongToTenant(
                $categoryIds,
                $tenant?->getManager()->getMorphName(),
                $tenant?->id,
            );

            $slug = $this->availableSlug($slug, isset($attributes['slug']), $tenant?->getManager()->getMorphName(), $tenant?->id);

            $now = $this->now();
            $offerData = [
                'uuid' => $this->uuid(),
                'tenant_id' => $tenant?->id,
                'tenant' => $tenant?->getManager()->getMorphName(),
                'partner_id' => $partnerId,
                'name' => $name,
                'slug' => $slug,
                'description' => $attributes['description'] ?? null,
                'summary' => $attributes['summary'] ?? null,
                'type' => $type,
                'status' => $status->value,
                'code' => $attributes['code'] ?? null,
                'url' => $attributes['url'] ?? null,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'currency' => $currency,
                'terms' => $attributes['terms'] ?? null,
                'valid_from' => $validFrom,
                'valid_until' => $validUntil,
                'max_claims' => $maxClaims,
                'redemption_limit' => $redemptionLimit,
                'redemption_limit_per_user' => $perUserLimit,
                'limit_period' => $limitPeriod,
                'claimed_count' => 0,
                'redeemed_count' => 0,
                'featured' => (int) $featured,
                'position' => $position,
                'eligibility' => json_encode($eligibility, JSON_THROW_ON_ERROR),
                'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $offersTable = $this->table(OffersModels::OFFERS, \Marktic\Offers\Offers\Models\Offers::TABLE);
            $columns = array_keys($offerData);
            $sql = 'INSERT INTO ' . $offersTable . ' (' . implode(', ', $columns) . ') VALUES ('
                . implode(', ', array_fill(0, count($columns), '?')) . ')';
            $this->database()->execute($sql, array_values($offerData));
            $offerId = (int) $this->database()->lastInsertId();

            $pivotTable = $this->table(
                OffersModels::OFFER_CATEGORIES,
                OffersModels::OFFER_CATEGORIES_TABLE,
            );
            foreach ($categoryIds as $categoryId) {
                $this->database()->execute(
                    'INSERT INTO ' . $pivotTable
                    . ' (offer_id, category_id, created_at, updated_at) VALUES (?, ?, ?, ?)',
                    [$offerId, $categoryId, $now, $now],
                );
            }

            return $this->hydrateOffer(['id' => $offerId] + $offerData);
        });
    }

    private function optionalLimit(mixed $value, string $field): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        $limit = filter_var($value, FILTER_VALIDATE_INT);
        if ($limit === false || $limit < 0) {
            throw new InvalidArgumentException($field . ' must be a non-negative integer or null.');
        }

        return $limit;
    }

    private function formatDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!$value instanceof DateTimeInterface && !is_string($value)) {
            throw new InvalidArgumentException('Offer dates must be date strings or DateTimeInterface values.');
        }

        $date = $value instanceof DateTimeInterface
            ? DateTimeImmutable::createFromInterface($value)
            : new DateTimeImmutable($value, new DateTimeZone('UTC'));

        return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    private function categoryIds(mixed $value): array
    {
        if (!is_array($value)) {
            throw new InvalidArgumentException('category_ids must be an array of category identifiers.');
        }

        $ids = [];
        foreach ($value as $categoryId) {
            $id = filter_var($categoryId, FILTER_VALIDATE_INT);
            if ($id === false || $id < 1) {
                throw new InvalidArgumentException('category_ids must contain positive integers.');
            }
            $ids[$id] = $id;
        }

        return array_values($ids);
    }

    private function assertCategoriesBelongToTenant(
        array $categoryIds,
        ?string $tenantType,
        int|string|null $tenantId,
    ): void
    {
        if ($categoryIds === []) {
            return;
        }

        $categories = $this->table(OffersModels::CATEGORIES, \Marktic\Offers\Categories\Models\Categories::TABLE);
        $placeholders = implode(', ', array_fill(0, count($categoryIds), '?'));
        $tenantCondition = $tenantType === null && $tenantId === null
            ? 'tenant IS NULL AND tenant_id IS NULL'
            : 'tenant = ? AND tenant_id = ?';
        $parameters = $categoryIds;
        if ($tenantType !== null || $tenantId !== null) {
            $parameters[] = $tenantType;
            $parameters[] = $tenantId;
        }
        $rows = $this->database()->fetchAll(
            'SELECT id FROM ' . $categories . ' WHERE id IN (' . $placeholders . ') AND ' . $tenantCondition,
            $parameters,
        );
        if (count($rows) !== count($categoryIds)) {
            throw new OfferNotFound('Offer category not found.');
        }
    }

    private function slug(string $value): string
    {
        $slug = strtolower(trim($value));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');
        if ($slug === '' || strlen($slug) > 255) {
            throw new InvalidArgumentException('Offer slug must contain 1 to 255 URL-safe characters.');
        }

        return $slug;
    }

    protected function now(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
    }
}
