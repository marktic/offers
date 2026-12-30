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
use Marktic\Offers\Redemptions\Exceptions\RedemptionStateException;
use Marktic\Offers\Utility\OffersModels;
use Nip\Records\Record;

class UpdateOffer extends AbstractRedemptionAction
{
    public function handle(int $id, array $attributes, ?Record $tenant = null): Offer
    {
        if ($id < 1) {
            throw new InvalidArgumentException('Offer id must be positive.');
        }

        $allowed = [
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

        return $this->transaction(function () use ($id, $attributes, $tenant): Offer {
            $current = $this->lockOffer($id, $tenant);
            $tenantType = $tenant?->getManager()->getMorphName() ?? $current['tenant'];
            $tenantId = $tenant?->id ?? $current['tenant_id'];
            $tenantCondition = $tenantType === null && $tenantId === null
                ? 'tenant IS NULL AND tenant_id IS NULL'
                : 'tenant = ? AND tenant_id = ?';
            $tenantParameters = $tenantType === null && $tenantId === null
                ? []
                : [$tenantType, $tenantId];
            $data = [];
            foreach (['name', 'description', 'summary', 'valid_from', 'valid_until', 'code', 'url', 'terms'] as $field) {
                if (array_key_exists($field, $attributes)) {
                    $data[$field] = $field === 'valid_from' || $field === 'valid_until'
                        ? $this->formatDate($attributes[$field])
                        : $attributes[$field];
                }
            }

            if (array_key_exists('slug', $attributes) || array_key_exists('name', $attributes)) {
                $data['slug'] = $this->slug((string) ($attributes['slug'] ?? $attributes['name']));
            }

            if (isset($data['slug'])) {
                $data['slug'] = $this->availableSlug(
                    $data['slug'],
                    isset($attributes['slug']),
                    $tenantType,
                    $tenantId,
                    $id,
                );
            }

            $partnerId = isset($attributes['partner_id'])
                ? filter_var($attributes['partner_id'], FILTER_VALIDATE_INT)
                : (int) $current['partner_id'];
            if ($partnerId === false || $partnerId < 1) {
                throw new InvalidArgumentException('partner_id must be a positive integer.');
            }
            $partners = $this->table(OffersModels::PARTNERS, \Marktic\Offers\Partners\Models\Partners::TABLE);
            if ($this->database()->fetchOne(
                'SELECT id FROM ' . $partners . ' WHERE id = ? AND ' . $tenantCondition,
                [$partnerId, ...$tenantParameters],
            ) === false) {
                throw new OfferNotFound('Offer partner not found.');
            }
            if (isset($attributes['partner_id'])) {
                $data['partner_id'] = $partnerId;
            }

            if (isset($attributes['type'])) {
                $data['type'] = OfferType::assertSupported((string) $attributes['type']);
            }
            if (isset($attributes['status'])) {
                $data['status'] = OfferStatus::from((string) $attributes['status'])->value;
            }
            OfferType::validateAttributes(
                (string) ($data['type'] ?? $current['type']),
                array_replace($current, $data),
            );
            if (array_key_exists('discount_type', $attributes)) {
                $discountType = $attributes['discount_type'];
                if ($discountType !== null && !in_array($discountType, ['percentage', 'fixed'], true)) {
                    throw new InvalidArgumentException('discount_type must be percentage or fixed.');
                }
                $data['discount_type'] = $discountType;
            }
            if (array_key_exists('discount_value', $attributes)) {
                $discountValue = $attributes['discount_value'];
                if ($discountValue !== null && (!is_numeric($discountValue) || (float) $discountValue < 0)) {
                    throw new InvalidArgumentException('discount_value must be a non-negative number.');
                }
                $data['discount_value'] = $discountValue;
            }
            if (array_key_exists('currency', $attributes)) {
                $currency = $attributes['currency'];
                if ($currency !== null && !preg_match('/\A[A-Z]{3}\z/', (string) $currency)) {
                    throw new InvalidArgumentException('currency must be a three-letter uppercase ISO code.');
                }
                $data['currency'] = $currency;
            }
            if (array_key_exists('url', $attributes) && $attributes['url'] !== null) {
                $scheme = is_string($attributes['url']) ? parse_url($attributes['url'], PHP_URL_SCHEME) : null;
                if (
                    !is_string($attributes['url'])
                    || filter_var($attributes['url'], FILTER_VALIDATE_URL) === false
                    || !in_array(strtolower((string) $scheme), ['http', 'https'], true)
                ) {
                    throw new InvalidArgumentException('url must be an HTTP or HTTPS URL.');
                }
            }
            if (array_key_exists('featured', $attributes)) {
                $featured = filter_var($attributes['featured'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($featured === null) {
                    throw new InvalidArgumentException('featured must be a boolean value.');
                }
                $data['featured'] = (int) $featured;
            }
            if (array_key_exists('position', $attributes)) {
                $position = filter_var($attributes['position'], FILTER_VALIDATE_INT);
                if ($position === false) {
                    throw new InvalidArgumentException('position must be an integer.');
                }
                $data['position'] = $position;
            }
            foreach (['max_claims', 'redemption_limit', 'redemption_limit_per_user'] as $field) {
                if (array_key_exists($field, $attributes)) {
                    $data[$field] = $this->optionalLimit($attributes[$field], $field);
                    if ($data[$field] === 0 && $field === 'redemption_limit_per_user') {
                        throw new InvalidArgumentException('redemption_limit_per_user must be positive or null.');
                    }
                }
            }
            if (array_key_exists('limit_period', $attributes) || array_key_exists('redemption_limit_per_user', $data)) {
                $limits = array_replace($current, $data);
                $data['limit_period'] = $this->limitPeriod(
                    array_key_exists('limit_period', $attributes)
                        ? $attributes['limit_period']
                        : ($limits['redemption_limit_per_user'] === null ? null : $current['limit_period']),
                    $limits['redemption_limit_per_user'] === null ? null : (int) $limits['redemption_limit_per_user'],
                );
            }
            foreach (['eligibility', 'metadata'] as $field) {
                if (array_key_exists($field, $attributes)) {
                    if (!is_array($attributes[$field])) {
                        throw new InvalidArgumentException($field . ' must be a JSON object.');
                    }
                    $data[$field] = json_encode($attributes[$field], JSON_THROW_ON_ERROR);
                }
            }

            $start = $data['valid_from'] ?? $current['valid_from'];
            $end = $data['valid_until'] ?? $current['valid_until'];
            if ($start !== null && $end !== null && $start >= $end) {
                throw new InvalidArgumentException('valid_until must be later than valid_from.');
            }
            if (
                isset($data['max_claims'])
                && $data['max_claims'] !== null
                && $data['max_claims'] < (int) $current['claimed_count']
            ) {
                throw new RedemptionStateException('max_claims cannot be lower than claims already recorded.');
            }
            if (
                isset($data['redemption_limit'])
                && $data['redemption_limit'] !== null
                && $data['redemption_limit'] < (int) $current['redeemed_count']
            ) {
                throw new RedemptionStateException('redemption_limit cannot be lower than redemptions already recorded.');
            }

            if (array_key_exists('name', $data)) {
                $data['name'] = trim((string) $data['name']);
                if ($data['name'] === '' || strlen($data['name']) > 255) {
                    throw new InvalidArgumentException('Offer name must be between 1 and 255 characters.');
                }
            }
            if ($data !== []) {
                $data['updated_at'] = $this->now();
                $sets = array_map(static fn (string $field): string => $field . ' = ?', array_keys($data));
                $offers = $this->table(OffersModels::OFFERS, \Marktic\Offers\Offers\Models\Offers::TABLE);
                $this->database()->execute(
                    'UPDATE ' . $offers . ' SET ' . implode(', ', $sets) . ' WHERE id = ?',
                    [...array_values($data), $id],
                );
            }

            if (array_key_exists('category_ids', $attributes)) {
                $categoryIds = $this->categoryIds($attributes['category_ids']);
                $this->assertCategoriesBelongToTenant($categoryIds, $tenantType, $tenantId);
                $pivot = $this->table(OffersModels::OFFER_CATEGORIES, OffersModels::OFFER_CATEGORIES_TABLE);
                $this->database()->execute('DELETE FROM ' . $pivot . ' WHERE offer_id = ?', [$id]);
                $now = $this->now();
                foreach ($categoryIds as $categoryId) {
                    $this->database()->execute(
                        'INSERT INTO ' . $pivot
                        . ' (offer_id, category_id, created_at, updated_at) VALUES (?, ?, ?, ?)',
                        [$id, $categoryId, $now, $now],
                    );
                }
            }

            $updated = array_replace($current, $data, ['updated_at' => $data['updated_at'] ?? $current['updated_at']]);

            return $this->hydrateOffer($updated);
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
}
