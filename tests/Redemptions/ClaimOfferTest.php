<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Redemptions;

use Marktic\Offers\Offers\Actions\ListAvailableOffers;
use Marktic\Offers\Offers\Models\Offers;
use Marktic\Offers\Redemptions\Actions\CancelRedemption;
use Marktic\Offers\Redemptions\Actions\ClaimOffer;
use Marktic\Offers\Redemptions\Actions\ListRedemptions;
use Marktic\Offers\Redemptions\Actions\RedeemOffer;
use Marktic\Offers\Redemptions\Exceptions\ClaimLimitReached;
use Marktic\Offers\Redemptions\Exceptions\EligibilityDenied;
use Marktic\Offers\Redemptions\Exceptions\OfferNotFound;
use Marktic\Offers\Redemptions\Exceptions\OfferUnavailable;
use Marktic\Offers\Redemptions\Exceptions\RedemptionStateException;
use Marktic\Offers\Tests\Support\DatabaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class ClaimOfferTest extends DatabaseTestCase
{
    public function testClaimReturnsTheSharedCodeAndIsCounted(): void
    {
        $offer = $this->createOffer();

        $receipt = $this->claimAction()->handle($offer->id, 'members', '7');

        self::assertSame('SHARED', $receipt->redemption->code);
        self::assertSame('claimed', $receipt->redemption->status);
        self::assertSame(1, $this->claimedCount($offer->id));
    }

    public function testEachVoucherClaimGetsItsOwnCode(): void
    {
        $offer = $this->createOffer(['type' => 'voucher', 'code' => null]);

        $first = $this->claimAction()->handle($offer->id, 'members', '7');
        $second = $this->claimAction()->handle($offer->id, 'members', '8');

        self::assertNotSame('', (string) $first->redemption->code);
        self::assertNotSame($first->redemption->code, $second->redemption->code);
    }

    public function testClaimIsDeniedWithoutAPolicyOrWhenThePolicyRefuses(): void
    {
        $offer = $this->createOffer();

        foreach ([new ClaimOffer($this->connection), $this->claimAction(false)] as $action) {
            try {
                $action->handle($offer->id, 'members', '7');
                self::fail('The claim must be denied.');
            } catch (EligibilityDenied) {
                self::assertSame(0, $this->claimedCount($offer->id));
            }
        }
    }

    public function testPerSubjectLimitOnlyCountsThatSubject(): void
    {
        $offer = $this->createOffer(['redemption_limit_per_user' => 1]);
        $this->claimAction()->handle($offer->id, 'members', '7');
        $this->claimAction()->handle($offer->id, 'members', '8');

        $this->expectException(RedemptionStateException::class);
        $this->claimAction()->handle($offer->id, 'members', '7');
    }

    public function testCancelledClaimFreesTheSubjectLimit(): void
    {
        $offer = $this->createOffer(['redemption_limit_per_user' => 1]);
        $receipt = $this->claimAction()->handle($offer->id, 'members', '7');
        (new CancelRedemption($this->connection))->handle($receipt->token, 'members', '7');

        $this->claimAction()->handle($offer->id, 'members', '7');

        self::assertSame(1, $this->claimedCount($offer->id));
    }

    public function testTotalClaimLimit(): void
    {
        $offer = $this->createOffer(['max_claims' => 1]);
        $this->claimAction()->handle($offer->id, 'members', '7');

        $this->expectException(ClaimLimitReached::class);
        $this->claimAction()->handle($offer->id, 'members', '8');
    }

    /** @param array<string, mixed> $attributes */
    #[DataProvider('unavailableOffers')]
    public function testUnavailableOfferCannotBeClaimed(array $attributes): void
    {
        $offer = $this->createOffer($attributes);

        $this->expectException(OfferUnavailable::class);
        $this->claimAction()->handle($offer->id, 'members', '7');
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function unavailableOffers(): array
    {
        return [
            'draft' => [['status' => 'draft']],
            'not started' => [['valid_from' => '+1 day']],
            'expired' => [['valid_until' => '-1 day']],
        ];
    }

    public function testOfferOfAnInactivePartnerCannotBeClaimed(): void
    {
        $offer = $this->createOffer(['partner_id' => $this->createPartner(null, 'inactive')]);

        $this->expectException(OfferUnavailable::class);
        $this->claimAction()->handle($offer->id, 'members', '7');
    }

    public function testOfferOfAnotherTenantCannotBeClaimed(): void
    {
        $offer = $this->createOffer([], $this->tenant(1));
        $this->claimAction()->handle($offer->id, 'members', '7', [], $this->tenant(1));

        $this->expectException(OfferNotFound::class);
        $this->claimAction()->handle($offer->id, 'members', '7', [], $this->tenant(2));
    }

    public function testListsAreLimitedToTheTenant(): void
    {
        foreach ([1, 2] as $tenantId) {
            $tenant = $this->tenant($tenantId);
            $offer = $this->createOffer(['name' => 'Offer ' . $tenantId], $tenant);
            $this->claimAction()->handle($offer->id, 'members', (string) $tenantId, [], $tenant);
        }

        $claims = (new ListRedemptions($this->connection))->handle(['tenant' => $this->tenant(2)]);
        $offers = (new ListAvailableOffers($this->connection))->handle(['tenant' => $this->tenant(2)]);

        self::assertSame(['2'], array_map(static fn ($claim) => (string) $claim->subject_id, $claims));
        self::assertSame(['Offer 2'], array_map(static fn ($item) => $item->name, $offers));
        self::assertInstanceOf(Offers::class, $offers[0]->getManager());
        self::assertCount(2, (new ListRedemptions($this->connection))->handle());
    }

    public function testClaimCanBeRedeemedOnce(): void
    {
        $offer = $this->createOffer();
        $receipt = $this->claimAction()->handle($offer->id, 'members', '7');

        $redemption = (new RedeemOffer($this->connection))->handle($receipt->token, 'members', '7');
        self::assertSame('redeemed', $redemption->status);

        $this->expectException(RedemptionStateException::class);
        (new RedeemOffer($this->connection))->handle($receipt->token, 'members', '7');
    }

    private function claimedCount(int $offerId): int
    {
        return (int) $this->database->fetchColumn(
            'SELECT claimed_count FROM mkt_offers_offers WHERE id = ?',
            [$offerId],
        );
    }
}
