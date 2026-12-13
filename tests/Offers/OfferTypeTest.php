<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Offers;

use InvalidArgumentException;
use Marktic\Offers\Offers\Types\OfferType;
use PHPUnit\Framework\TestCase;

final class OfferTypeTest extends TestCase
{
    public function testBuiltInOfferTypesAndLabelsAreAvailable(): void
    {
        self::assertSame(
            [
                OfferType::DiscountCode => 'Discount code',
                OfferType::DiscountLink => 'Discount link',
                OfferType::Voucher => 'Voucher',
                OfferType::FreeProduct => 'Free product',
                OfferType::FreeService => 'Free service',
                OfferType::SpecialPrice => 'Special price',
                OfferType::MembershipCard => 'Membership card',
                OfferType::ExclusiveAccess => 'Exclusive access',
            ],
            array_intersect_key(OfferType::all(), array_flip([
                OfferType::DiscountCode,
                OfferType::DiscountLink,
                OfferType::Voucher,
                OfferType::FreeProduct,
                OfferType::FreeService,
                OfferType::SpecialPrice,
                OfferType::MembershipCard,
                OfferType::ExclusiveAccess,
            ])),
        );
    }

    public function testHostCanRegisterAnOfferTypeWithoutSchemaChanges(): void
    {
        OfferType::register('community_benefit', 'Community benefit');

        self::assertTrue(OfferType::isSupported('community_benefit'));
        self::assertSame('Community benefit', OfferType::label('community_benefit'));
    }

    public function testOfferTypeIdentifiersAreValidated(): void
    {
        $this->expectException(InvalidArgumentException::class);

        OfferType::register('unsafe type');
    }

    public function testPublishedDiscountCodeRequiresCode(): void
    {
        $this->expectException(InvalidArgumentException::class);

        OfferType::validateAttributes(OfferType::DiscountCode, ['status' => 'published']);
    }

    public function testPublishedDiscountLinkRequiresAbsoluteUrl(): void
    {
        $this->expectException(InvalidArgumentException::class);

        OfferType::validateAttributes(OfferType::DiscountLink, [
            'status' => 'published',
            'url' => 'ftp://example.test/discount',
        ]);
    }

    public function testCustomValidatorReceivesOfferAttributes(): void
    {
        OfferType::register('custom_benefit_test', 'Custom benefit', static function (array $attributes): void {
            if (($attributes['required_value'] ?? null) !== 'present') {
                throw new InvalidArgumentException('required_value is missing.');
            }
        });

        OfferType::validateAttributes('custom_benefit_test', ['required_value' => 'present']);

        $this->expectException(InvalidArgumentException::class);
        OfferType::validateAttributes('custom_benefit_test', []);
    }
}
