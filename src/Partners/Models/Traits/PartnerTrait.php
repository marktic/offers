<?php

declare(strict_types=1);

namespace Marktic\Offers\Partners\Models\Traits;

use ByTIC\MediaLibrary\HasMedia\HasMediaTrait;
use ByTIC\MediaLibrary\MediaRepository\MediaRepository;
use Marktic\Offers\AbstractBase\Models\Tenancy\HasTenantRecord;
use Marktic\Offers\Utility\OffersModels;
use Marktic\Offers\Partners\Types\PartnerStatus;
use InvalidArgumentException;
use Nip\Records\Record;
use RuntimeException;

trait PartnerTrait
{
    use HasMediaTrait;
    use HasTenantRecord;

    /** Plain text: escape it before printing. */
    public function getName(): string
    {
        return (string) $this->name;
    }

    public static function create(array $attributes): static
    {
        $allowed = ['name', 'slug', 'description', 'status', 'metadata', 'tenant', 'website', 'url', 'email'];
        $unknown = array_diff(array_keys($attributes), $allowed);
        if ($unknown !== []) {
            throw new InvalidArgumentException('Unsupported catalog attributes: ' . implode(', ', $unknown));
        }

        $name = self::catalogString($attributes['name'] ?? null, 'name', 255, false);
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
        $manager = OffersModels::partners();
        $slug = self::catalogString($attributes['slug'] ?? self::slugFromName($name), 'slug', 255, false);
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
        $status = self::catalogString($attributes['status'] ?? PartnerStatus::Active->value, 'status', 32, false);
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
            'description' => self::catalogString($attributes['description'] ?? null, 'description', 65535, true),
            'status' => $status,
            'metadata' => self::metadata($attributes['metadata'] ?? null),
            'website' => self::url($attributes['website'] ?? null, 'website'),
            'url' => self::url($attributes['url'] ?? null, 'url'),
            'email' => self::email($attributes['email'] ?? null),
            'created_at' => $now,
            'updated_at' => $now,
        ];
        $record = $manager->getNew();
        $record->fill($data);
        if (!$record->insert()) {
            throw new RuntimeException('Unable to create the catalog record.');
        }

        return $record;
    }

    public function delete(?Record $tenant = null): void
    {
        $manager = $this->getManager();
        $query = $manager->newQuery()->where('id = ?', $this->id);
        if ($tenant !== null) {
            $query->where('tenant = ?', $tenant->getManager()->getMorphName())
                ->where('tenant_id = ?', $tenant->id);
        }
        $persisted = $manager->findOneByQuery($query);
        if ($persisted === null) {
            throw new RuntimeException('Partner not found.');
        }
        $manager->delete($persisted);
    }

    public function registerMediaConversions(): void
    {
        $this->addMediaConversion('thumb')
            ->performOnCollections('logos')
            ->scaleDown(400, 400);
    }

    /** Logos come in any shape, so the host's minimum image size does not apply to them. */
    public function registerMediaCollections(MediaRepository $mediaRepository): void
    {
        $constraint = $mediaRepository->getCollection('logos')->getConstraint();
        $constraint->minWidth = null;
        $constraint->minHeight = null;
    }

    public function isActive(): bool
    {
        return $this->status === \Marktic\Offers\Partners\Types\PartnerStatus::Active->value;
    }

    public function getLogoUrl(): ?string
    {
        return $this->hasLogo() ? $this->getLogo()->getFullUrl('thumb') : null;
    }

    private static function catalogString(mixed $value, string $field, int $maxLength, bool $nullable): ?string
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
        $value = self::catalogString($value, $field, 2048, true);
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
        $value = self::catalogString($value, 'email', 255, true);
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

    private static function slugExists(\Nip\Records\RecordManager $manager, string $slug, ?Record $tenant): bool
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
