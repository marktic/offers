<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Actions;

use Bytic\Actions\Action;
use Marktic\Offers\Offers\Types\LimitPeriod;
use Marktic\Offers\Redemptions\Exceptions\OfferNotFound;
use Marktic\Offers\Utility\OffersModels;
use Nip\Records\Record;
use mysqli;
use PDO;
use RuntimeException;
use Throwable;

abstract class AbstractRedemptionAction extends Action
{
    private ?RedemptionConnection $database = null;

    public function __construct(protected PDO|mysqli|null $connection = null)
    {
    }

    protected function database(): RedemptionConnection
    {
        return $this->database ??= new RedemptionConnection(
            $this->connection ??= \Marktic\Offers\Utility\DatabaseConnection::resolve(),
        );
    }

    protected function driver(): string
    {
        return $this->database()->driver();
    }

    protected function transaction(callable $callback): mixed
    {
        $database = $this->database();
        $savepoint = $database->begin();

        try {
            $result = $callback();
            $database->commit($savepoint);

            return $result;
        } catch (Throwable $exception) {
            $database->rollBack($savepoint);

            throw $exception;
        }
    }

    protected function lockOffer(int $offerId, ?Record $tenant = null): array
    {
        $table = $this->table(OffersModels::OFFERS, \Marktic\Offers\Offers\Models\Offers::TABLE);
        if ($this->driver() === 'sqlite') {
            $this->database()->execute(
                'UPDATE ' . $table . ' SET claimed_count = claimed_count WHERE id = ?',
                [$offerId],
            );
        } elseif (!in_array($this->driver(), ['mysql', 'pgsql'], true)) {
            throw new RuntimeException('Offers redemption locking is supported only with MySQL, PostgreSQL, or SQLite.');
        }

        $sql = 'SELECT * FROM ' . $table . ' WHERE id = ?';
        $parameters = [$offerId];
        if ($tenant !== null) {
            $sql .= ' AND tenant = ? AND tenant_id = ?';
            $parameters[] = $tenant->getManager()->getMorphName();
            $parameters[] = $tenant->id;
        }
        if ($this->driver() !== 'sqlite') {
            $sql .= ' FOR UPDATE';
        }

        $offer = $this->database()->fetchOne($sql, $parameters);
        if (!is_array($offer)) {
            throw new OfferNotFound('Offer not found.');
        }

        return $offer;
    }

    protected function lockPartner(int $partnerId, ?Record $tenant = null): array
    {
        $table = $this->table(OffersModels::PARTNERS, \Marktic\Offers\Partners\Models\Partners::TABLE);
        $sql = 'SELECT * FROM ' . $table . ' WHERE id = ?';
        $parameters = [$partnerId];
        if ($tenant !== null) {
            $sql .= ' AND tenant = ? AND tenant_id = ?';
            $parameters[] = $tenant->getManager()->getMorphName();
            $parameters[] = $tenant->id;
        }
        if ($this->driver() !== 'sqlite') {
            $sql .= ' FOR UPDATE';
        }

        $partner = $this->database()->fetchOne($sql, $parameters);
        if (!is_array($partner) || $partner['status'] !== 'active') {
            throw new \Marktic\Offers\Redemptions\Exceptions\OfferUnavailable('Offer partner is not active.');
        }

        return $partner;
    }

    /**
     * Counts the subject's claims in the current period. Callers that act on the
     * result must hold the offer lock and ask for current rows with $lock.
     *
     * @param array<string, mixed> $offer
     */
    protected function claimAllowance(
        array $offer,
        string $subjectType,
        string $subjectId,
        bool $lock = false,
    ): ClaimAllowance {
        $sql = 'SELECT id FROM '
            . $this->table(OffersModels::REDEMPTIONS, \Marktic\Offers\Redemptions\Models\Redemptions::TABLE)
            . " WHERE offer_id = ? AND subject_type = ? AND subject_id = ? AND status IN ('claimed', 'redeemed')";
        $parameters = [$offer['id'], $subjectType, $subjectId];

        $period = LimitPeriod::tryFrom((string) ($offer['limit_period'] ?? ''));
        $now = new \DateTimeImmutable('now');
        $timezone = \Marktic\Offers\Utility\PackageConfig::timezone();
        if ($period !== null) {
            $sql .= ' AND claimed_at >= ?';
            $parameters[] = $period->start($now, $timezone)->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        }
        if ($lock && $this->driver() !== 'sqlite') {
            $sql .= ' FOR UPDATE';
        }
        $limit = $offer['redemption_limit_per_user'] ?? null;

        return new ClaimAllowance(
            $limit === null ? null : (int) $limit,
            count($this->database()->fetchAll($sql, $parameters)),
            $period?->next($now, $timezone),
        );
    }

    protected function lockRedemption(int $offerId, int $redemptionId): array
    {
        $table = $this->table(OffersModels::REDEMPTIONS, \Marktic\Offers\Redemptions\Models\Redemptions::TABLE);
        $sql = 'SELECT * FROM ' . $table . ' WHERE offer_id = ? AND id = ?';
        if ($this->driver() !== 'sqlite') {
            $sql .= ' FOR UPDATE';
        }

        $redemption = $this->database()->fetchOne($sql, [$offerId, $redemptionId]);
        if (!is_array($redemption)) {
            throw new \Marktic\Offers\Redemptions\Exceptions\RedemptionNotFound('Redemption not found.');
        }

        return $redemption;
    }

    protected function findRedemptionForToken(string $tokenHash): array
    {
        $table = $this->table(OffersModels::REDEMPTIONS, \Marktic\Offers\Redemptions\Models\Redemptions::TABLE);
        $redemption = $this->database()->fetchOne(
            'SELECT id, offer_id FROM ' . $table . ' WHERE token_hash = ?',
            [$tokenHash],
        );
        if (!is_array($redemption)) {
            throw new \Marktic\Offers\Redemptions\Exceptions\RedemptionNotFound('Redemption not found.');
        }

        return [
            'id' => (int) $redemption['id'],
            'offer_id' => (int) $redemption['offer_id'],
        ];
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
            throw new \InvalidArgumentException('A valid host subject type and identifier are required.');
        }
    }

    protected function assertToken(string $token): string
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/i', $token)) {
            throw new \Marktic\Offers\Redemptions\Exceptions\RedemptionNotFound('Redemption not found.');
        }

        return hash('sha256', $token);
    }

    protected function assertTokenMatches(array $redemption, string $tokenHash): void
    {
        if (!hash_equals((string) $redemption['token_hash'], $tokenHash)) {
            throw new \Marktic\Offers\Redemptions\Exceptions\RedemptionNotFound('Redemption not found.');
        }
    }

    protected function assertOfferAvailable(array $offer): void
    {
        if ($offer['status'] !== 'published') {
            throw new \Marktic\Offers\Redemptions\Exceptions\OfferUnavailable('Offer is not published.');
        }

        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        if ($offer['valid_from'] !== null && new \DateTimeImmutable($offer['valid_from'], new \DateTimeZone('UTC')) > $now) {
            throw new \Marktic\Offers\Redemptions\Exceptions\OfferUnavailable('Offer is not available yet.');
        }
        if ($offer['valid_until'] !== null && new \DateTimeImmutable($offer['valid_until'], new \DateTimeZone('UTC')) < $now) {
            throw new \Marktic\Offers\Redemptions\Exceptions\OfferUnavailable('Offer has expired.');
        }
    }

    protected function now(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s');
    }

    protected function hydrateRedemption(array $redemption): \Marktic\Offers\Redemptions\Models\Redemption
    {
        unset($redemption['token_hash']);

        return $this->newRecord(\Marktic\Offers\Utility\OffersModels::redemptions(), $redemption);
    }

    protected function hydrateOffer(array $offer): \Marktic\Offers\Offers\Models\Offer
    {
        return $this->newRecord(\Marktic\Offers\Utility\OffersModels::offers(), $offer);
    }

    /** Build the record with the model class of the configured repository, so host classes are honoured. */
    private function newRecord(\Nip\Records\RecordManager $repository, array $data): Record
    {
        $class = $repository->getModel();
        $record = new $class($data);
        $record->setManager($repository);

        return $record;
    }

    /** A slug made from the name gets a number when it is taken; one chosen by the caller is refused. */
    protected function availableSlug(
        string $slug,
        bool $chosen,
        ?string $tenantType,
        int|string|null $tenantId,
        int $exceptId = 0,
    ): string {
        $table = $this->table(OffersModels::OFFERS, \Marktic\Offers\Offers\Models\Offers::TABLE);
        $sql = 'SELECT id FROM ' . $table . ' WHERE slug = ? AND id <> ? AND ';
        $sql .= $tenantType === null ? 'tenant IS NULL AND tenant_id IS NULL' : 'tenant = ? AND tenant_id = ?';
        $scope = $tenantType === null ? [$exceptId] : [$exceptId, $tenantType, $tenantId];

        $candidate = $slug;
        for ($suffix = 2; $this->database()->fetchOne($sql, [$candidate, ...$scope]) !== false; ++$suffix) {
            if ($chosen) {
                throw new \InvalidArgumentException('The offer slug is already in use.');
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

    protected function codesTable(): string
    {
        return $this->table(OffersModels::CODES, \Marktic\Offers\Codes\Models\OfferCodes::TABLE);
    }

    /** @return ?string The period's value, or null for lifetime. */
    protected function limitPeriod(mixed $value, ?int $perUserLimit): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $period = is_string($value) ? LimitPeriod::tryFrom($value) : null;
        if ($period === null) {
            throw new \InvalidArgumentException('limit_period must be month, year or null.');
        }
        if ($perUserLimit === null) {
            throw new \InvalidArgumentException('limit_period needs a redemption_limit_per_user.');
        }

        return $period->value;
    }

    protected function table(string $name, string $default): string
    {
        $table = \Marktic\Offers\Utility\PackageConfig::tableName($name, $default) ?? $default;
        if (!preg_match('/\A[A-Za-z_][A-Za-z0-9_]*(?:\.[A-Za-z_][A-Za-z0-9_]*)?\z/', $table)) {
            throw new RuntimeException('Invalid configured Offers table name.');
        }

        $quote = $this->driver() === 'mysql' ? '`' : '"';

        return implode('.', array_map(
            static fn (string $segment): string => $quote . $segment . $quote,
            explode('.', $table),
        ));
    }
}
