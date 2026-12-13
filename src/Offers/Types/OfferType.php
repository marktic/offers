<?php

declare(strict_types=1);

namespace Marktic\Offers\Offers\Types;

use InvalidArgumentException;

final class OfferType
{
    public const Discount = 'discount';
    public const Access = 'access';
    public const Custom = 'custom';

    private const BUILT_INS = [
        self::Discount,
        self::Access,
        self::Custom,
    ];

    /** @var array<string, true> */
    private static array $registered = [];

    public static function register(string $type): void
    {
        self::validate($type);
        self::$registered[$type] = true;
    }

    public static function isSupported(string $type): bool
    {
        return in_array($type, self::BUILT_INS, true) || isset(self::$registered[$type]);
    }

    /** @return list<string> */
    public static function all(): array
    {
        return array_values(array_unique([...self::BUILT_INS, ...array_keys(self::$registered)]));
    }

    public static function assertSupported(string $type): string
    {
        self::validate($type);
        if (!self::isSupported($type)) {
            throw new InvalidArgumentException('Unsupported offer type: ' . $type);
        }

        return $type;
    }

    private static function validate(string $type): void
    {
        if (!preg_match('/\A[a-z][a-z0-9_]{0,31}\z/', $type)) {
            throw new InvalidArgumentException('Offer types must be lowercase identifiers of at most 32 characters.');
        }
    }
}
