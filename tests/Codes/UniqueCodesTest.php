<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Codes;

use InvalidArgumentException;
use Marktic\Offers\Codes\Actions\AddOfferCodes;
use Marktic\Offers\Codes\Actions\CountOfferCodes;
use Marktic\Offers\Codes\Actions\RemoveOfferCodes;
use Marktic\Offers\Codes\CodeList;
use Marktic\Offers\Offers\Actions\DeleteOffer;
use Marktic\Offers\Offers\Actions\ListAvailableOffers;
use Marktic\Offers\Offers\Models\Offer;
use Marktic\Offers\Redemptions\Actions\CancelRedemption;
use Marktic\Offers\Redemptions\Exceptions\CodesExhausted;
use Marktic\Offers\Redemptions\Exceptions\OfferNotFound;
use Marktic\Offers\Redemptions\Exceptions\RedemptionStateException;
use Marktic\Offers\Tests\Support\DatabaseTestCase;

final class UniqueCodesTest extends DatabaseTestCase
{
    public function testAddingSkipsCodesTheOfferAlreadyHas(): void
    {
        $offer = $this->uniqueOffer("A1\nA2");

        $result = $this->add($offer, "A2\nA3\nA3\na1");

        self::assertSame(2, $result->added);
        self::assertSame(2, $result->skipped);
        self::assertSame(4, (new CountOfferCodes($this->connection))->handle($offer)->total);
    }

    public function testEachClaimTakesTheNextCodeUntilNoneAreLeft(): void
    {
        $offer = $this->uniqueOffer("A1\nA2");
        self::assertCount(1, (new ListAvailableOffers($this->connection))->handle());

        $codes = [
            $this->claimAction()->handle($offer->id, 'members', '7')->redemption->code,
            $this->claimAction()->handle($offer->id, 'members', '8')->redemption->code,
        ];

        self::assertSame(['A1', 'A2'], $codes);
        $counts = (new CountOfferCodes($this->connection))->handle($offer);
        self::assertSame([2, 0], [$counts->claimed, $counts->free()]);
        self::assertSame([], (new ListAvailableOffers($this->connection))->handle());

        try {
            $this->claimAction()->handle($offer->id, 'members', '9');
            self::fail('There is no code left.');
        } catch (CodesExhausted) {
            self::assertSame(2, (int) $this->database->fetchColumn('SELECT COUNT(*) FROM mkt_offers_redemptions'));
        }
    }

    public function testClaimedCodeIsNeitherCancelledNorRemoved(): void
    {
        $offer = $this->uniqueOffer("A1\nA2");
        $receipt = $this->claimAction()->handle($offer->id, 'members', '7');
        $ids = array_map('intval', array_column(
            $this->database->fetchAll('SELECT id FROM mkt_offers_codes'),
            'id',
        ));

        self::assertSame(1, (new RemoveOfferCodes($this->connection))->handle($offer->id, $ids));
        self::assertSame('A1', $this->database->fetchColumn('SELECT code FROM mkt_offers_codes'));

        $this->expectException(RedemptionStateException::class);
        (new CancelRedemption($this->connection))->handle($receipt->token, 'members', '7');
    }

    public function testCodesBelongToTheTenantsUniqueCodeOffers(): void
    {
        $offer = $this->createOffer(['type' => 'unique_code', 'code' => null], $this->tenant(1));
        try {
            (new AddOfferCodes($this->connection))->handle($offer->id, CodeList::fromText('A1'), $this->tenant(2));
            self::fail('Another tenant must not add codes.');
        } catch (OfferNotFound) {
            self::assertSame(0, (new CountOfferCodes($this->connection))->handle($offer)->total);
        }

        $this->expectException(InvalidArgumentException::class);
        $this->add($this->createOffer(), 'A1');
    }

    public function testDeletingAnUnclaimedOfferDeletesItsCodes(): void
    {
        $offer = $this->uniqueOffer('A1');

        (new DeleteOffer($this->connection))->handle($offer->id);

        self::assertSame(0, (int) $this->database->fetchColumn('SELECT COUNT(*) FROM mkt_offers_codes'));
    }

    public function testAddsLargeBatches(): void
    {
        $offer = $this->uniqueOffer('A1');

        self::assertSame(1200, $this->add($offer, implode("\n", range(1, 1200)))->added);
    }

    private function uniqueOffer(string $codes): Offer
    {
        $offer = $this->createOffer(['type' => 'unique_code', 'code' => null]);
        $this->add($offer, $codes);

        return $offer;
    }

    private function add(Offer $offer, string $codes): \Marktic\Offers\Codes\Actions\AddOfferCodesResult
    {
        return (new AddOfferCodes($this->connection))->handle($offer->id, CodeList::fromText($codes));
    }
}
