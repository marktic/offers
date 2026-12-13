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
use RuntimeException;

class CreateOffer extends AbstractRedemptionAction
{
    public function handle(array $attributes): Offer
    {
        $allowed = [
            'partner_id',
            'name',
            'description',
            'type',
            'status',
            'starts_at',
            'ends_at',
            'max_claims',
            'max_redemptions',
            'redemption_limit_per_user',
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

        $type = OfferType::assertSupported((string) ($attributes['type'] ?? OfferType::Discount));
        $status = OfferStatus::from((string) ($attributes['status'] ?? OfferStatus::Draft->value));
        $eligibility = $attributes['eligibility'] ?? [];
        $metadata = $attributes['metadata'] ?? [];
        if (!is_array($eligibility) || !is_array($metadata)) {
            throw new InvalidArgumentException('eligibility and metadata must be JSON objects.');
        }

        $maxClaims = $this->optionalLimit($attributes['max_claims'] ?? null, 'max_claims');
        $maxRedemptions = $this->optionalLimit($attributes['max_redemptions'] ?? null, 'max_redemptions');
        $perUserLimit = $this->optionalLimit(
            $attributes['redemption_limit_per_user'] ?? null,
            'redemption_limit_per_user',
        );
        if ($perUserLimit === 0) {
            throw new InvalidArgumentException('redemption_limit_per_user must be positive or null.');
        }
        $startsAt = $this->formatDate($attributes['starts_at'] ?? null);
        $endsAt = $this->formatDate($attributes['ends_at'] ?? null);
        if ($startsAt !== null && $endsAt !== null && $startsAt >= $endsAt) {
            throw new InvalidArgumentException('ends_at must be later than starts_at.');
        }
        $categoryIds = $this->categoryIds($attributes['category_ids'] ?? []);

        return $this->transaction(function () use (
            $partnerId,
            $name,
            $attributes,
            $type,
            $status,
            $eligibility,
            $metadata,
            $maxClaims,
            $maxRedemptions,
            $perUserLimit,
            $startsAt,
            $endsAt,
            $categoryIds,
        ): Offer {
            $partnersTable = $this->table(OffersModels::PARTNERS, \Marktic\Offers\Partners\Models\Partners::TABLE);
            $partner = $this->database()->fetchOne(
                'SELECT id FROM ' . $partnersTable . ' WHERE id = ?',
                [$partnerId],
            );
            if ($partner === false) {
                throw new OfferNotFound('Offer partner not found.');
            }

            $now = $this->now();
            $offerData = [
                'uuid' => $this->uuid(),
                'partner_id' => $partnerId,
                'name' => $name,
                'description' => $attributes['description'] ?? null,
                'type' => $type,
                'status' => $status->value,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'max_claims' => $maxClaims,
                'max_redemptions' => $maxRedemptions,
                'redemption_limit_per_user' => $perUserLimit,
                'claimed_count' => 0,
                'redeemed_count' => 0,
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

            return new Offer(['id' => $offerId] + $offerData);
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

    private function now(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
    }
}
