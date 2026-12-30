<?php

declare(strict_types=1);

namespace Marktic\Offers\Offers\Actions;

use InvalidArgumentException;
use Marktic\Offers\Offers\Models\Offer;
use Marktic\Offers\Offers\Types\OfferType;
use Marktic\Offers\Redemptions\Actions\AbstractRedemptionAction;
use Marktic\Offers\Utility\OffersModels;
use Nip\Records\Record;

class ListAvailableOffers extends AbstractRedemptionAction
{
    /**
     * @param array{tenant?: Record, partner_id?: int, category_id?: int, type?: string, featured?: bool, search?: string, page?: int, per_page?: int} $filters
     * @return list<Offer>
     */
    public function handle(array $filters = []): array
    {
        $allowed = ['tenant', 'partner_id', 'category_id', 'type', 'featured', 'search', 'page', 'per_page'];
        if (array_diff(array_keys($filters), $allowed) !== []) {
            throw new InvalidArgumentException('Unsupported offer list filter.');
        }

        $page = filter_var($filters['page'] ?? 1, FILTER_VALIDATE_INT);
        $perPage = filter_var($filters['per_page'] ?? 24, FILTER_VALIDATE_INT);
        if ($page === false || $page < 1 || $perPage === false || $perPage < 1 || $perPage > 100) {
            throw new InvalidArgumentException('Offer listing page must be positive and per_page must be between 1 and 100.');
        }

        $conditions = [
            "o.status = 'published'",
            'p.status = ?',
            '(o.valid_from IS NULL OR o.valid_from <= ?)',
            '(o.valid_until IS NULL OR o.valid_until >= ?)',
            '(o.max_claims IS NULL OR o.claimed_count < o.max_claims)',
            '(o.redemption_limit IS NULL OR o.redeemed_count < o.redemption_limit)',
            "(o.type <> 'unique_code' OR EXISTS (SELECT 1 FROM " . $this->codesTable()
                . ' uc WHERE uc.offer_id = o.id AND uc.redemption_id IS NULL))',
        ];
        $parameters = ['active', $this->now(), $this->now()];
        if (array_key_exists('tenant', $filters)) {
            $tenant = $filters['tenant'];
            if (
                !$tenant instanceof Record
                || !is_int($tenant->id) && !(is_string($tenant->id) && ctype_digit($tenant->id))
                || (int) $tenant->id < 1
            ) {
                throw new InvalidArgumentException('tenant must be a host record.');
            }
            $conditions[] = 'o.tenant = ? AND o.tenant_id = ?';
            $conditions[] = 'p.tenant = o.tenant AND p.tenant_id = o.tenant_id';
            $parameters[] = $tenant->getManager()->getMorphName();
            $parameters[] = $tenant->id;
        }
        foreach (['partner_id', 'category_id'] as $field) {
            if (isset($filters[$field])) {
                $id = filter_var($filters[$field], FILTER_VALIDATE_INT);
                if ($id === false || $id < 1) {
                    throw new InvalidArgumentException($field . ' must be a positive integer.');
                }
                if ($field === 'partner_id') {
                    $conditions[] = 'o.partner_id = ?';
                } else {
                    $pivot = $this->table(
                        OffersModels::OFFER_CATEGORIES,
                        OffersModels::OFFER_CATEGORIES_TABLE,
                    );
                    if (isset($filters['tenant'])) {
                        $categories = $this->table(
                            OffersModels::CATEGORIES,
                            \Marktic\Offers\Categories\Models\Categories::TABLE,
                        );
                        $conditions[] = 'EXISTS (SELECT 1 FROM ' . $pivot . ' oc INNER JOIN ' . $categories
                            . ' c ON c.id = oc.category_id WHERE oc.offer_id = o.id AND oc.category_id = ?'
                            . ' AND c.tenant = o.tenant AND c.tenant_id = o.tenant_id)';
                    } else {
                        $conditions[] = 'EXISTS (SELECT 1 FROM ' . $pivot
                            . ' oc WHERE oc.offer_id = o.id AND oc.category_id = ?)';
                    }
                }
                $parameters[] = $id;
            }
        }
        if (isset($filters['type'])) {
            $conditions[] = 'o.type = ?';
            $parameters[] = OfferType::assertSupported((string) $filters['type']);
        }
        if (array_key_exists('featured', $filters)) {
            $featured = filter_var($filters['featured'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($featured === null) {
                throw new InvalidArgumentException('featured must be a boolean value.');
            }
            $conditions[] = 'o.featured = ?';
            $parameters[] = (int) $featured;
        }
        if (isset($filters['search']) && trim((string) $filters['search']) !== '') {
            $search = '%' . trim((string) $filters['search']) . '%';
            $conditions[] = '(o.name LIKE ? OR o.summary LIKE ? OR o.description LIKE ?)';
            array_push($parameters, $search, $search, $search);
        }

        $offers = $this->table(OffersModels::OFFERS, \Marktic\Offers\Offers\Models\Offers::TABLE);
        $partners = $this->table(OffersModels::PARTNERS, \Marktic\Offers\Partners\Models\Partners::TABLE);
        $sql = 'SELECT o.* FROM ' . $offers . ' o INNER JOIN ' . $partners . ' p ON p.id = o.partner_id'
            . ' WHERE ' . implode(' AND ', $conditions)
            . ' ORDER BY o.featured DESC, o.position ASC, o.name ASC LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage);
        $rows = $this->database()->fetchAll($sql, $parameters);

        return array_map(fn (array $row): Offer => $this->hydrateOffer($row), $rows);
    }
}
