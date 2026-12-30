<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Offers;

use DateTimeImmutable;
use DateTimeZone;
use Marktic\Offers\Offers\Types\LimitPeriod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LimitPeriodTest extends TestCase
{
    #[DataProvider('periods')]
    public function testPeriodFollowsTheLocalCalendar(
        LimitPeriod $period,
        string $atUtc,
        string $startUtc,
        string $nextUtc,
    ): void {
        $utc = new DateTimeZone('UTC');
        $at = new DateTimeImmutable($atUtc, $utc);
        $bucharest = new DateTimeZone('Europe/Bucharest');

        self::assertSame($startUtc, $period->start($at, $bucharest)->setTimezone($utc)->format('Y-m-d H:i'));
        self::assertSame($nextUtc, $period->next($at, $bucharest)->setTimezone($utc)->format('Y-m-d H:i'));
    }

    /** @return array<string, array{LimitPeriod, string, string, string}> */
    public static function periods(): array
    {
        return [
            'month' => [LimitPeriod::Month, '2027-01-31 12:00', '2026-12-31 22:00', '2027-01-31 22:00'],
            'already the next month in Bucharest' => [
                LimitPeriod::Month, '2027-01-31 22:30', '2027-01-31 22:00', '2027-02-28 22:00',
            ],
            'month in which summer time starts' => [
                LimitPeriod::Month, '2027-03-30 12:00', '2027-02-28 22:00', '2027-03-31 21:00',
            ],
            'year' => [LimitPeriod::Year, '2027-07-15 12:00', '2026-12-31 22:00', '2027-12-31 22:00'],
        ];
    }
}
