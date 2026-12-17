<?php

declare(strict_types=1);

namespace Marktic\Offers\AbstractBase\Models;

use InvalidArgumentException;
use Marktic\Offers\Partners\Types\PartnerStatus;
use Nip\Records\Record;
use Nip\Records\RecordManager;
use RuntimeException;

final class CatalogRecordFactory
{
    public static function create(RecordManager $manager, array $attributes, bool $partner): Record
    {
        $allowed = ['name', 'slug', 'description', 'status', 'metadata', 'tenant'];
        if ($partner) {
            array_push($allowed, 'website', 'url', 'email');
        } else {
            $allowed[] = 'position';
        }
        $unknown = array_diff(array_keys($attributes), $allowed);
        if ($unknown !== []) {
            throw new InvalidArgumentException('Unsupported catalog attributes: ' . implode(', ', $unknown));
        }

        $name = self::string($attributes['name'] ?? null, 'name', 255, false);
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

        $slug = self::string($attributes['slug'] ?? self::slugFromName($name), 'slug', 255, false);
        if (!preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug)) {
            throw new InvalidArgumentException('slug must contain lowercase ASCII words separated by hyphens.');
        }
        $providedSlug = array_key_exists('slug', $attributes);
        $baseSlug = $slug;
        for ($suffix = 2; self::slugExists($manager, $slug, $tenant); ++$suffix) {
            if ($providedSlug) {
                throw new InvalidArgumentException('The catalog slug is already in use.');
            }
            $ending = '-' . $suffix;
            $slug = rtrim(substr($baseSlug, 0, 255 - strlen($ending)), '-') . $ending;
        }
        $status = self::string($attributes['status'] ?? PartnerStatus::Active->value, 'status', 32, false);
        if (PartnerStatus::tryFrom($status) === null) {
            throw new InvalidArgumentException('Invalid catalog status.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $data = [
            'uuid' => self::uuid(),
            'tenant_id' => $tenant?->id,
            'tenant' => $tenant?->getManager()->getMorphName(),
            'name' => $name,
            'slug' => $slug,
            'description' => self::string($attributes['description'] ?? null, 'description', 65535, true),
            'status' => $status,
            'metadata' => self::metadata($attributes['metadata'] ?? null),
        ];
        if ($partner) {
            $data['website'] = self::url($attributes['website'] ?? null, 'website');
            $data['url'] = self::url($attributes['url'] ?? null, 'url');
            $data['email'] = self::email($attributes['email'] ?? null);
        } else {
            $position = filter_var($attributes['position'] ?? 0, FILTER_VALIDATE_INT);
            if ($position === false || $position < -2147483648 || $position > 2147483647) {
                throw new InvalidArgumentException('position must be a 32-bit integer.');
            }
            $data['position'] = $position;
        }
        $data['created_at'] = $data['updated_at'] = $now;

        $record = $manager->getNew();
        $record->fill($data);
        if (!$record->insert()) {
            throw new RuntimeException('Unable to create the catalog record.');
        }

        return $record;
    }

    public static function delete(Record $record, ?Record $tenant): void
    {
        $manager = $record->getManager();
        $query = $manager->newQuery()->where('id = ?', $record->id);
        if ($tenant !== null) {
            $query->where('tenant = ?', $tenant->getManager()->getMorphName())
                ->where('tenant_id = ?', $tenant->id);
        }
        $persisted = $manager->findOneByQuery($query);
        if ($persisted === null) {
            throw new RuntimeException(ucfirst(strtolower((new \ReflectionClass($record))->getShortName())) . ' not found.');
        }
        $manager->delete($persisted);
    }

    private static function string(mixed $value, string $field, int $maxLength, bool $nullable): ?string
    {
        if ($value === null && $nullable) {
            return null;
        }
        if (!is_string($value)) {
            throw new InvalidArgumentException($field . ' must be a string' . ($nullable ? ' or null.' : '.'));
        }

        $value = trim($value);
        if (
            str_contains($value, "\0")
            || preg_match('//u', $value) !== 1
            || strlen($value) > $maxLength
            || (!$nullable && $value === '')
        ) {
            throw new InvalidArgumentException('Invalid ' . $field . ' value.');
        }

        return $value;
    }

    private static function metadata(mixed $metadata): ?string
    {
        if ($metadata === null) {
            return null;
        }
        if (!is_array($metadata)) {
            throw new InvalidArgumentException('metadata must be an array or null.');
        }
        $encoded = json_encode($metadata, JSON_THROW_ON_ERROR);
        if (strlen($encoded) > 65535) {
            throw new InvalidArgumentException('metadata is too long.');
        }

        return $encoded;
    }

    private static function url(mixed $value, string $field): ?string
    {
        $value = self::string($value, $field, 2048, true);
        if ($value === null) {
            return null;
        }
        $scheme = parse_url($value, PHP_URL_SCHEME);
        if (!filter_var($value, FILTER_VALIDATE_URL) || !in_array(strtolower((string) $scheme), ['http', 'https'], true)) {
            throw new InvalidArgumentException($field . ' must be an HTTP or HTTPS URL.');
        }

        return $value;
    }

    private static function email(mixed $value): ?string
    {
        $value = self::string($value, 'email', 255, true);
        if ($value !== null && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('email must be a valid email address.');
        }

        return $value;
    }

    private static function slugFromName(string $name): string
    {
        $ascii = function_exists('iconv') ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) : $name;
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($ascii === false ? $name : $ascii)), '-');
        if ($slug === '') {
            throw new InvalidArgumentException('A slug is required when the name cannot be converted to ASCII.');
        }

        return rtrim(substr($slug, 0, 255), '-');
    }

    private static function slugExists(RecordManager $manager, string $slug, ?Record $tenant): bool
    {
        $query = $manager->newQuery()->where('slug = ?', $slug);
        if ($tenant === null) {
            $query->where('tenant IS NULL')->where('tenant_id IS NULL');
        } else {
            $query->where('tenant = ?', $tenant->getManager()->getMorphName())
                ->where('tenant_id = ?', $tenant->id);
        }

        return $manager->findOneByQuery($query) !== null;
    }

    private static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
