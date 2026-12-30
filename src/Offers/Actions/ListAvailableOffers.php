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

        $query = OffersModels::offers()->newAvailableQuery($this->now());
        if (array_key_exists('tenant', $filters)) {
            $tenant = $filters['tenant'];
            if (
                !$tenant instanceof Record
                || !is_int($tenant->id) && !(is_string($tenant->id) && ctype_digit($tenant->id))
                || (int) $tenant->id < 1
            ) {
                throw new InvalidArgumentException('tenant must be a host record.');
            }
            $query->where('tenant = ?', $tenant->getManager()->getMorphName())->where('tenant_id = ?', $tenant->id);
        }
        foreach (['partner_id', 'category_id'] as $field) {
            if (isset($filters[$field])) {
                $id = filter_var($filters[$field], FILTER_VALIDATE_INT);
                if ($id === false || $id < 1) {
                    throw new InvalidArgumentException($field . ' must be a positive integer.');
                }
                $query->where(
                    $field === 'partner_id' ? 'partner_id = ?' : 'id IN ?',
                    $field === 'partner_id' ? $id : OffersModels::offers()->newCategoryQuery($id, $filters['tenant'] ?? null),
                );
            }
        }
        if (isset($filters['type'])) {
            $query->where('type = ?', OfferType::assertSupported((string) $filters['type']));
        }
        if (array_key_exists('featured', $filters)) {
            $featured = filter_var($filters['featured'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($featured === null) {
                throw new InvalidArgumentException('featured must be a boolean value.');
            }
            $query->where('featured = ?', (int) $featured);
        }
        if (isset($filters['search']) && trim((string) $filters['search']) !== '') {
            $search = '%' . trim((string) $filters['search']) . '%';
            $query->where('name LIKE ? OR summary LIKE ? OR description LIKE ?', [$search, $search, $search]);
        }

        $query->order(['featured', 'desc'], ['position', 'asc'], ['name', 'asc'])
            ->limit(($page - 1) * $perPage, $perPage);

        return array_values(OffersModels::offers()->findByQuery($query)->all());
    }
}
