<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Actions;

use InvalidArgumentException;
use Marktic\Offers\Offers\Types\RedemptionStatus;
use Marktic\Offers\Utility\OffersModels;
use Nip\Records\Record;

class ListRedemptions extends AbstractRedemptionAction
{
    /**
     * @param array{tenant?: \Nip\Records\Record, offer_id?: int, subject_type?: string, subject_id?: string, status?: string, page?: int, per_page?: int} $filters
     * @return list<\Marktic\Offers\Redemptions\Models\Redemption>
     */
    public function handle(array $filters = []): array
    {
        $allowed = ['tenant', 'offer_id', 'subject_type', 'subject_id', 'status', 'page', 'per_page'];
        if (array_diff(array_keys($filters), $allowed) !== []) {
            throw new InvalidArgumentException('Unsupported redemption list filter.');
        }
        if (isset($filters['subject_type']) !== isset($filters['subject_id'])) {
            throw new InvalidArgumentException('subject_type and subject_id must be provided together.');
        }

        $conditions = [];
        $parameters = [];
        if (array_key_exists('tenant', $filters)) {
            $tenant = $filters['tenant'];
            if (!$tenant instanceof Record || (int) $tenant->id < 1) {
                throw new InvalidArgumentException('tenant must be a host record.');
            }
            $offers = $this->table(OffersModels::OFFERS, \Marktic\Offers\Offers\Models\Offers::TABLE);
            $conditions[] = 'offer_id IN (SELECT id FROM ' . $offers . ' WHERE tenant = ? AND tenant_id = ?)';
            $parameters[] = $tenant->getManager()->getMorphName();
            $parameters[] = $tenant->id;
        }
        if (isset($filters['offer_id'])) {
            $offerId = filter_var($filters['offer_id'], FILTER_VALIDATE_INT);
            if ($offerId === false || $offerId < 1) {
                throw new InvalidArgumentException('offer_id must be positive.');
            }
            $conditions[] = 'offer_id = ?';
            $parameters[] = $offerId;
        }
        if (isset($filters['subject_type'])) {
            $this->assertSubject((string) $filters['subject_type'], (string) $filters['subject_id']);
            $conditions[] = 'subject_type = ? AND subject_id = ?';
            $parameters[] = $filters['subject_type'];
            $parameters[] = $filters['subject_id'];
        }
        if (isset($filters['status'])) {
            RedemptionStatus::from((string) $filters['status']);
            $conditions[] = 'status = ?';
            $parameters[] = $filters['status'];
        }

        $page = filter_var($filters['page'] ?? 1, FILTER_VALIDATE_INT);
        $perPage = filter_var($filters['per_page'] ?? 24, FILTER_VALIDATE_INT);
        if ($page === false || $page < 1 || $perPage === false || $perPage < 1 || $perPage > 100) {
            throw new InvalidArgumentException('Redemption listing page must be positive and per_page must be between 1 and 100.');
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $redemptions = $this->table(
            OffersModels::REDEMPTIONS,
            \Marktic\Offers\Redemptions\Models\Redemptions::TABLE,
        );
        $rows = $this->database()->fetchAll(
            'SELECT id, uuid, offer_id, subject_type, subject_id, code, status, claimed_at, redeemed_at, '
            . 'cancelled_at, expires_at, metadata, created_at, updated_at FROM ' . $redemptions
            . $where . ' ORDER BY claimed_at DESC LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage),
            $parameters,
        );

        return array_map(
            fn (array $row): \Marktic\Offers\Redemptions\Models\Redemption => $this->hydrateRedemption($row),
            $rows,
        );
    }
}
