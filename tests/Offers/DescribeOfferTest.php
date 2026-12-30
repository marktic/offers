<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Offers;

use DateTimeImmutable;
use DateTimeZone;
use Marktic\Offers\Offers\Actions\DescribeOffer;
use PHPUnit\Framework\TestCase;

final class DescribeOfferTest extends TestCase
{
    private string $timezone;

    protected function setUp(): void
    {
        $this->timezone = date_default_timezone_get();
        date_default_timezone_set('Europe/Bucharest');
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->timezone);
    }

    public function testStoredUtcTimesAreShownInLocalTime(): void
    {
        self::assertSame('01.01.2027', DescribeOffer::date('2026-12-31 22:00:00'));
        self::assertSame('01.07.2027 15:30', DescribeOffer::date('2027-07-01 12:30:00', 'd.m.Y H:i'));
        self::assertSame(
            '31.12.2026',
            DescribeOffer::date(new DateTimeImmutable('2026-12-31 21:59:59', new DateTimeZone('UTC'))),
        );
    }

    public function testMissingTimesAreEmpty(): void
    {
        self::assertSame('', DescribeOffer::date(null));
        self::assertSame('', DescribeOffer::date(''));
    }
}
