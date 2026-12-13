<?php

declare(strict_types=1);

namespace Marktic\Offers\Partners\Actions;

use InvalidArgumentException;
use Nip\Records\Record;
use Marktic\Offers\Redemptions\Actions\AbstractRedemptionAction;
use PDO;
use PDOStatement;
use RuntimeException;

abstract class AbstractCatalogAction extends AbstractRedemptionAction
{
    abstract protected function catalogTable(): string;

    abstract protected function modelClass(): string;

    abstract protected function entityName(): string;

    abstract protected function referenceTable(): string;

    abstract protected function referenceColumn(): string;

    protected function partnerFields(): bool
    {
        return false;
    }

    protected function createRecord(array $attributes): object
    {
        $data = $this->validateAttributes($attributes, true);

        return $this->transaction(function () use ($data): object {
            $table = $this->catalogTable();
            $tenantId = $data['tenant_id'] ?? null;
            $tenantType = $data['tenant'] ?? null;
            $data['slug'] = $data['slug'] ?? $this->availableSlug(
                $table,
                $data['name'],
                $tenantId,
                $tenantType,
            );
            $this->assertSlugAvailable($table, $data['slug'], null, $tenantId, $tenantType);
            $data = ['uuid' => $this->uuid()] + $data;
            $data += ['description' => null];
            if ($this->partnerFields()) {
                $data += ['website' => null, 'status' => 'active'];
            }
            $data['created_at'] = $data['updated_at'] = $this->now();
            $columns = array_keys($data);
            $sql = 'INSERT INTO ' . $table . ' (' . implode(', ', $columns) . ') VALUES ('
                . implode(', ', array_fill(0, count($columns), '?')) . ')';
            if ($this->driver() === 'pgsql') {
                $row = $this->fetchRow($sql . ' RETURNING id', array_values($data));
                $id = (int) ($row['id'] ?? 0);
            } else {
                $this->executeStatement($sql, array_values($data));
                $id = (int) $this->database()->lastInsertId();
            }
            if ($id < 1) {
                throw new RuntimeException('Unable to obtain the created ' . $this->entityName() . ' id.');
            }

            $class = $this->modelClass();

            return new $class(['id' => $id] + $data);
        });
    }

    protected function updateRecord(int $id, array $attributes, ?Record $tenant = null): object
    {
        $this->assertId($id);
        $data = $this->validateAttributes($attributes, false);

        return $this->transaction(function () use ($id, $data, $tenant): object {
            $current = $this->lockRecord($id, $tenant);
            if (isset($data['slug'])) {
                $this->assertSlugAvailable(
                    $this->catalogTable(),
                    $data['slug'],
                    $id,
                    $current['tenant_id'],
                    $current['tenant'],
                );
            }
            if ($data !== []) {
                $data['updated_at'] = $this->now();
                $sets = array_map(static fn (string $field): string => $field . ' = ?', array_keys($data));
                $this->executeStatement(
                    'UPDATE ' . $this->catalogTable() . ' SET ' . implode(', ', $sets) . ' WHERE id = ?',
                    [...array_values($data), $id],
                );
            }
            $class = $this->modelClass();

            return new $class(array_replace($current, $data));
        });
    }

    protected function deleteRecord(int $id, ?Record $tenant = null): void
    {
        $this->assertId($id);
        $this->transaction(function () use ($id, $tenant): void {
            $this->lockRecord($id, $tenant);
            $sql = 'SELECT ' . $this->referenceColumn() . ' FROM ' . $this->referenceTable()
                . ' WHERE ' . $this->referenceColumn() . ' = ?';
            if ($this->driver() !== 'sqlite') {
                $sql .= ' FOR UPDATE';
            }
            if ($this->fetchRow($sql, [$id]) !== false) {
                throw new RuntimeException(ucfirst($this->entityName()) . ' with assigned offers cannot be deleted.');
            }
            $this->executeStatement('DELETE FROM ' . $this->catalogTable() . ' WHERE id = ?', [$id]);
        });
    }

    protected function listRecords(array $filters, int $limit, int $offset): array
    {
        if ($limit < 1 || $limit > 1000 || $offset < 0) {
            throw new InvalidArgumentException('Limit must be between 1 and 1000 and offset must be non-negative.');
        }
        $allowed = $this->partnerFields() ? ['name', 'slug', 'status', 'tenant'] : ['name', 'slug', 'status', 'position', 'tenant'];
        if (array_diff(array_keys($filters), $allowed) !== []) {
            throw new InvalidArgumentException('Unsupported ' . $this->entityName() . ' filters.');
        }
        $conditions = [];
        $values = [];
        foreach ($filters as $field => $value) {
            if ($field === 'tenant') {
                if (
                    !$value instanceof Record
                    || !is_int($value->id) && !(is_string($value->id) && ctype_digit($value->id))
                    || (int) $value->id < 1
                ) {
                    throw new InvalidArgumentException('tenant must be a host record.');
                }
                $conditions[] = 'tenant = ? AND tenant_id = ?';
                $values[] = $value->getManager()->getMorphName();
                $values[] = $value->id;
                continue;
            }
            $validated = $this->validateAttributes([$field => $value], false);
            $conditions[] = $field . ' = ?';
            $values[] = $validated[$field];
        }
        $sql = 'SELECT * FROM ' . $this->catalogTable()
            . ($conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions))
            . ' ORDER BY id ASC LIMIT ' . $limit . ' OFFSET ' . $offset;
        $class = $this->modelClass();

        return array_map(static fn (array $row): object => new $class($row), $this->executeStatement($sql, $values)->fetchAll(PDO::FETCH_ASSOC));
    }

    private function validateAttributes(array $attributes, bool $creating): array
    {
        $allowed = ['name', 'slug', 'description', 'status', 'metadata'];
        if ($creating) {
            $allowed[] = 'tenant';
        }
        if ($this->partnerFields()) {
            array_push($allowed, 'website', 'url', 'email');
        } else {
            $allowed[] = 'position';
        }
        $unknown = array_diff(array_keys($attributes), $allowed);
        if ($unknown !== []) {
            throw new InvalidArgumentException('Unsupported ' . $this->entityName() . ' attributes: ' . implode(', ', $unknown));
        }
        if ($creating && !array_key_exists('name', $attributes)) {
            throw new InvalidArgumentException('A name is required.');
        }
        $data = [];
        foreach ($attributes as $field => $value) {
            if ($field === 'tenant') {
                if (!$value instanceof Record) {
                    throw new InvalidArgumentException('tenant must be a host record.');
                }
                $data['tenant_id'] = $value->id;
                $data['tenant'] = $value->getManager()->getMorphName();
                continue;
            }
            if ($field === 'metadata') {
                if ($value !== null && !is_array($value)) {
                    throw new InvalidArgumentException('metadata must be an array or null.');
                }
                $encoded = $value === null ? null : json_encode($value, JSON_THROW_ON_ERROR);
                if ($encoded !== null && strlen($encoded) > 65535) {
                    throw new InvalidArgumentException('metadata is too long.');
                }
                $data[$field] = $encoded;
                continue;
            }
            if ($field === 'position') {
                $position = is_int($value) || is_string($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;
                if ($position === false || $position < -2147483648 || $position > 2147483647) {
                    throw new InvalidArgumentException('position must be a 32-bit integer.');
                }
                $data[$field] = $position;
                continue;
            }
            if (in_array($field, ['description', 'website', 'url', 'email'], true)) {
                if ($value !== null && !is_string($value)) {
                    throw new InvalidArgumentException($field . ' must be a string or null.');
                }
                if ($value !== null && (str_contains($value, "\0") || preg_match('//u', $value) !== 1)) {
                    throw new InvalidArgumentException($field . ' must be valid UTF-8 without null bytes.');
                }
                $maxLength = match ($field) {
                    'website', 'url' => 2048,
                    'email' => 255,
                    default => 65535,
                };
                if ($value !== null && strlen($value) > $maxLength) {
                    throw new InvalidArgumentException($field . ' is too long.');
                }
                if (($field === 'website' || $field === 'url') && $value !== null) {
                    $value = trim($value);
                    $scheme = parse_url($value, PHP_URL_SCHEME);
                    if (!filter_var($value, FILTER_VALIDATE_URL) || !in_array(strtolower((string) $scheme), ['http', 'https'], true)) {
                        throw new InvalidArgumentException($field . ' must be an HTTP or HTTPS URL or null.');
                    }
                }
                if ($field === 'email' && $value !== null) {
                    $value = trim($value);
                    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        throw new InvalidArgumentException('email must be a valid email address or null.');
                    }
                }
                $data[$field] = $value;
                continue;
            }
            if (!is_string($value)) {
                throw new InvalidArgumentException($field . ' must be a string.');
            }
            $value = trim($value);
            if (str_contains($value, "\0") || preg_match('//u', $value) !== 1) {
                throw new InvalidArgumentException($field . ' must be valid UTF-8 without null bytes.');
            }
            if ($field === 'name' && ($value === '' || strlen($value) > 255)) {
                throw new InvalidArgumentException('name must be between 1 and 255 bytes.');
            }
            if ($field === 'slug' && (strlen($value) > 255 || !preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $value))) {
                throw new InvalidArgumentException('slug must contain lowercase ASCII words separated by hyphens, up to 255 bytes.');
            }
            if ($field === 'status' && \Marktic\Offers\Partners\Types\PartnerStatus::tryFrom($value) === null) {
                throw new InvalidArgumentException('Invalid ' . $this->entityName() . ' status.');
            }
            $data[$field] = $value;
        }

        return $data;
    }

    private function availableSlug(
        string $table,
        string $name,
        int|string|null $tenantId,
        ?string $tenantType,
    ): string
    {
        $ascii = function_exists('iconv') ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) : $name;
        $base = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($ascii === false ? $name : $ascii)), '-');
        if ($base === '') {
            throw new InvalidArgumentException('A slug is required when the name cannot be converted to ASCII.');
        }
        $base = rtrim(substr($base, 0, 255), '-');
        $slug = $base;
        for ($suffix = 2; $this->slugExists($table, $slug, null, $tenantId, $tenantType); ++$suffix) {
            $ending = '-' . $suffix;
            $slug = rtrim(substr($base, 0, 255 - strlen($ending)), '-') . $ending;
        }

        return $slug;
    }

    private function assertSlugAvailable(
        string $table,
        string $slug,
        ?int $exceptId = null,
        int|string|null $tenantId = null,
        ?string $tenantType = null,
    ): void
    {
        if ($this->slugExists($table, $slug, $exceptId, $tenantId, $tenantType)) {
            throw new InvalidArgumentException('The ' . $this->entityName() . ' slug is already in use.');
        }
    }

    private function slugExists(
        string $table,
        string $slug,
        ?int $exceptId = null,
        int|string|null $tenantId = null,
        ?string $tenantType = null,
    ): bool
    {
        $where = 'slug = ?';
        $parameters = [$slug];
        if ($tenantType === null && $tenantId === null) {
            $where .= ' AND tenant IS NULL AND tenant_id IS NULL';
        } else {
            $where .= ' AND tenant = ? AND tenant_id = ?';
            $parameters[] = $tenantType;
            $parameters[] = $tenantId;
        }
        if ($exceptId !== null) {
            $where .= ' AND id <> ?';
            $parameters[] = $exceptId;
        }

        return $this->fetchRow(
            'SELECT id FROM ' . $table . ' WHERE ' . $where,
            $parameters,
        ) !== false;
    }

    private function lockRecord(int $id, ?Record $tenant = null): array
    {
        $table = $this->catalogTable();
        if ($this->driver() === 'sqlite') {
            $this->executeStatement('UPDATE ' . $table . ' SET id = id WHERE id = ?', [$id]);
        } elseif (!in_array($this->driver(), ['mysql', 'pgsql'], true)) {
            throw new RuntimeException('Catalog locking is supported only with MySQL, PostgreSQL, or SQLite.');
        }
        $where = 'id = ?';
        $parameters = [$id];
        if ($tenant !== null) {
            $where .= ' AND tenant = ? AND tenant_id = ?';
            $parameters[] = $tenant->getManager()->getMorphName();
            $parameters[] = $tenant->id;
        }
        $row = $this->fetchRow(
            'SELECT * FROM ' . $table . ' WHERE ' . $where . ($this->driver() === 'sqlite' ? '' : ' FOR UPDATE'),
            $parameters,
        );
        if ($row === false) {
            throw new RuntimeException(ucfirst($this->entityName()) . ' not found.');
        }

        return $row;
    }

    private function assertId(int $id): void
    {
        if ($id < 1) {
            throw new InvalidArgumentException(ucfirst($this->entityName()) . ' id must be positive.');
        }
    }

    private function executeStatement(string $sql, array $parameters): PDOStatement
    {
        $statement = $this->database()->execute($sql, $parameters);
        if (!$statement instanceof PDOStatement || $statement->errorCode() !== '00000') {
            throw new RuntimeException('Unable to execute ' . $this->entityName() . ' database operation.');
        }

        return $statement;
    }

    private function fetchRow(string $sql, array $parameters): array|false
    {
        $row = $this->executeStatement($sql, $parameters)->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : false;
    }
}
