<?php

declare(strict_types=1);

namespace Marktic\Offers\Offers\Types;

use InvalidArgumentException;

final class OfferType
{
    public const DiscountCode = 'discount_code';
    public const UniqueCode = 'unique_code';
    public const DiscountLink = 'discount_link';
    public const Voucher = 'voucher';
    public const FreeProduct = 'free_product';
    public const FreeService = 'free_service';
    public const SpecialPrice = 'special_price';
    public const MembershipCard = 'membership_card';
    public const ExclusiveAccess = 'exclusive_access';

    private const BUILT_INS = [
        self::DiscountCode => 'Discount code',
        self::UniqueCode => 'Unique codes',
        self::DiscountLink => 'Discount link',
        self::Voucher => 'Voucher',
        self::FreeProduct => 'Free product',
        self::FreeService => 'Free service',
        self::SpecialPrice => 'Special price',
        self::MembershipCard => 'Membership card',
        self::ExclusiveAccess => 'Exclusive access',
    ];

    /** @var array<string, string> */
    private static array $registered = [];

    /** @var array<string, callable(array<string, mixed>): void> */
    private static array $validators = [];

    public static function register(
        string $type,
        ?string $label = null,
        ?callable $validator = null,
    ): void
    {
        self::validate($type);
        if (isset(self::BUILT_INS[$type])) {
            throw new InvalidArgumentException('Built-in offer types cannot be overridden.');
        }

        self::$registered[$type] = $label ?? $type;
        if ($validator !== null) {
            self::$validators[$type] = $validator;
        }
    }

    public static function isSupported(string $type): bool
    {
        return isset(self::BUILT_INS[$type]) || isset(self::$registered[$type]);
    }

    /** @return array<string, string> */
    public static function all(): array
    {
        return self::BUILT_INS + self::$registered;
    }

    public static function label(string $type): string
    {
        self::assertSupported($type);
        $key = 'mkt_offers-offers.labels.type.' . $type;
        if (function_exists('translator')) {
            try {
                $label = \translator()->trans($key);
                if (is_string($label) && $label !== $key) {
                    return $label;
                }
            } catch (\Throwable) {
            }
        }

        return self::$registered[$type] ?? self::BUILT_INS[$type];
    }

    public static function callToActionLabel(string $type): string
    {
        self::assertSupported($type);
        $key = 'mkt_offers-offers.labels.cta.' . $type;
        if (function_exists('translator')) {
            try {
                $label = \translator()->trans($key);
                if (is_string($label) && $label !== $key) {
                    return $label;
                }
            } catch (\Throwable) {
            }
        }

        return match ($type) {
            self::DiscountCode => 'Reveal code',
            self::UniqueCode => 'Get your code',
            self::DiscountLink => 'Get discount',
            self::Voucher => 'Claim voucher',
            self::FreeProduct, self::FreeService => 'Claim benefit',
            self::SpecialPrice => 'View offer',
            self::MembershipCard => 'Show membership card',
            self::ExclusiveAccess => 'Get access',
            default => self::$registered[$type] ?? $type,
        };
    }

    /** @param array<string, mixed> $attributes */
    public static function validateAttributes(string $type, array $attributes): void
    {
        self::assertSupported($type);
        $isPublished = ($attributes['status'] ?? null) === OfferStatus::Published->value;
        if ($isPublished) {
            if ($type === self::DiscountCode && trim((string) ($attributes['code'] ?? '')) === '') {
                throw new InvalidArgumentException('Published discount-code offers require a code.');
            }
            if ($type === self::DiscountLink) {
                $url = $attributes['url'] ?? '';
                $scheme = is_string($url) ? parse_url($url, PHP_URL_SCHEME) : null;
                if (
                    !is_string($url)
                    || filter_var($url, FILTER_VALIDATE_URL) === false
                    || !in_array(strtolower((string) $scheme), ['http', 'https'], true)
                ) {
                    throw new InvalidArgumentException('Published discount-link offers require an HTTP or HTTPS URL.');
                }
            }
            if (
                in_array($type, [self::FreeProduct, self::FreeService], true)
                && trim((string) ($attributes['description'] ?? $attributes['summary'] ?? '')) === ''
            ) {
                throw new InvalidArgumentException('Published product and service offers require a description.');
            }
        }

        if (isset(self::$validators[$type])) {
            (self::$validators[$type])($attributes);
        }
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
