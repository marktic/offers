<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Redemptions;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Marktic\Offers\Offers\Actions\UpdateOffer;
use Marktic\Offers\Offers\Types\LimitPeriod;
use Marktic\Offers\Redemptions\Actions\GetClaimAllowance;
use Marktic\Offers\Redemptions\Exceptions\RedemptionStateException;
use Marktic\Offers\Tests\Support\DatabaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class ClaimPeriodTest extends DatabaseTestCase
{
    #[DataProvider('periods')]
    public function testLimitCountsOnlyTheCurrentPeriod(string $period): void
    {
        $offer = $this->createOffer(['redemption_limit_per_user' => 1, 'limit_period' => $period]);
        $this->claimAction()->handle($offer->id, 'members', '7');
        self::assertTrue($this->allowance($offer)->isUsedUp());
        $this->assertClaimRefused($offer->id);

        $start = LimitPeriod::from($period)
            ->start(new DateTimeImmutable('now'), new DateTimeZone(date_default_timezone_get()))
            ->setTimezone(new DateTimeZone('UTC'));
        $this->moveClaims($start);
        $this->assertClaimRefused($offer->id);

        $this->moveClaims($start->modify('-1 second'));
        self::assertSame(1, $this->allowance($offer)->remaining());
        $this->claimAction()->handle($offer->id, 'members', '7');
        $this->assertClaimRefused($offer->id);
    }

    /** @return list<array{string}> */
    public static function periods(): array
    {
        return [['month'], ['year']];
    }

    public function testLifetimeLimitCountsOldClaims(): void
    {
        $offer = $this->createOffer(['redemption_limit_per_user' => 1]);
        $this->claimAction()->handle($offer->id, 'members', '7');
        $this->moveClaims(new DateTimeImmutable('-3 years', new DateTimeZone('UTC')));

        self::assertNull($this->allowance($offer)->renewsAt);
        $this->assertClaimRefused($offer->id);
    }

    public function testNoLimitIsUnlimited(): void
    {
        $offer = $this->createOffer();
        for ($i = 0; $i < 3; ++$i) {
            $this->claimAction()->handle($offer->id, 'members', '7');
        }

        $allowance = $this->allowance($offer);
        self::assertSame(3, $allowance->used);
        self::assertNull($allowance->remaining());
    }

    public function testRemovingTheLimitRemovesThePeriod(): void
    {
        $offer = $this->createOffer(['redemption_limit_per_user' => 2, 'limit_period' => 'month']);
        $update = new UpdateOffer($this->connection);

        self::assertSame('month', $update->handle($offer->id, ['redemption_limit_per_user' => 3])->limit_period);
        self::assertSame('year', $update->handle($offer->id, ['limit_period' => 'year'])->limit_period);
        self::assertNull($update->handle($offer->id, ['redemption_limit_per_user' => null])->limit_period);

        $this->expectException(InvalidArgumentException::class);
        $update->handle($offer->id, ['limit_period' => 'month']);
    }

    public function testUnknownPeriodIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->createOffer(['redemption_limit_per_user' => 1, 'limit_period' => 'week']);
    }

    private function allowance(\Marktic\Offers\Offers\Models\Offer $offer): \Marktic\Offers\Redemptions\Actions\ClaimAllowance
    {
        return (new GetClaimAllowance($this->connection))->handle($offer, 'members', '7');
    }

    private function assertClaimRefused(int $offerId): void
    {
        try {
            $this->claimAction()->handle($offerId, 'members', '7');
            self::fail('The limit must refuse this claim.');
        } catch (RedemptionStateException) {
            self::addToAssertionCount(1);
        }
    }

    private function moveClaims(DateTimeImmutable $at): void
    {
        $this->database->execute('UPDATE mkt_offers_redemptions SET claimed_at = ?', [$at->format('Y-m-d H:i:s')]);
    }
}
