<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Offers;

use InvalidArgumentException;
use Marktic\Offers\Categories\Actions\UpdateCategory;
use Marktic\Offers\Categories\Models\Category;
use Marktic\Offers\Codes\Actions\AddOfferCodes;
use Marktic\Offers\Codes\CodeList;
use Marktic\Offers\Offers\Actions\ArchiveOffer;
use Marktic\Offers\Offers\Actions\DeleteOffer;
use Marktic\Offers\Offers\Actions\ListAvailableOffers;
use Marktic\Offers\Offers\Actions\PublishOffer;
use Marktic\Offers\Offers\Actions\UpdateOffer;
use Marktic\Offers\Partners\Actions\ListPartners;
use Marktic\Offers\Partners\Actions\UpdatePartner;
use Marktic\Offers\Partners\Models\Partner;
use Marktic\Offers\Redemptions\Actions\GetRedemptionStatistics;
use Marktic\Offers\Redemptions\Actions\ListRedemptions;
use Marktic\Offers\Redemptions\Actions\RedeemOffer;
use Marktic\Offers\Redemptions\Exceptions\OfferNotFound;
use Marktic\Offers\Tests\Support\DatabaseTestCase;
use Marktic\Offers\Utility\OffersModels;
use RuntimeException;

final class ModelQueriesTest extends DatabaseTestCase
{
    public function testTextIsSavedAndFoundExactly(): void
    {
        $codes = ['0012', '12', '1e5', '1.50', 'WIN?', "O'NEIL\\", '0'];
        $offer = $this->createOffer(['type' => 'unique_code', 'code' => null, 'name' => "What? It's 5\\6", 'summary' => '007']);
        (new AddOfferCodes())->handle($offer->id, CodeList::fromText(implode("\n", $codes)));

        self::assertSame($codes, array_column($this->database->fetchAll('SELECT code FROM mkt_offers_codes ORDER BY id'), 'code'));
        self::assertSame(0, (new AddOfferCodes())->handle($offer->id, CodeList::fromText("WIN?\n0012"))->added);
        self::assertSame("What? It's 5\\6", $this->column($offer->id, 'name'));
        self::assertSame('007', $this->column($offer->id, 'summary'));

        self::assertSame('0012', $this->claimAction()->handle($offer->id, 'members?', '007')->redemption->code);
        $filters = static fn (string $id): array => ['subject_type' => 'members?', 'subject_id' => $id];
        self::assertCount(1, (new ListRedemptions())->handle($filters('007')));
        self::assertCount(0, (new ListRedemptions())->handle($filters('7')));

        (new UpdateOffer())->handle($offer->id, ['summary' => '1e3']);
        self::assertSame('1e3', $this->column($offer->id, 'summary'));
    }

    public function testANumericSlugOnlyMatchesItself(): void
    {
        $this->createOffer(['slug' => '2024-offer']);

        self::assertSame('2024', $this->createOffer(['slug' => '2024'])->slug);
    }

    public function testUpdateSavesZerosAndClearsOptionalValues(): void
    {
        $offer = $this->createOffer(['featured' => true, 'position' => 3, 'summary' => 'Text', 'max_claims' => 5]);

        (new UpdateOffer())->handle($offer->id, ['featured' => false, 'position' => 0, 'summary' => null, 'max_claims' => null]);

        $row = $this->database->fetchOne('SELECT * FROM mkt_offers_offers WHERE id = ?', [$offer->id]);
        self::assertSame([0, 0], [(int) $row['featured'], (int) $row['position']]);
        self::assertNull($row['summary']);
        self::assertNull($row['max_claims']);
        self::assertSame('Offer', $row['name']);
    }

    public function testCategoriesOfTheTenantAreSavedAndFiltered(): void
    {
        $tenant = $this->tenant(1);
        $food = Category::create(['name' => 'Food', 'tenant' => $tenant]);
        $travel = Category::create(['name' => 'Travel', 'tenant' => $tenant]);
        $foreign = Category::create(['name' => 'Food', 'tenant' => $this->tenant(2)]);
        self::assertSame('food', $foreign->slug);
        $offer = $this->createOffer(['category_ids' => [$food->id]], $tenant);
        $this->createOffer(['name' => 'Other'], $tenant);

        $found = static fn (Category $category): int => count(
            (new ListAvailableOffers())->handle(['tenant' => $tenant, 'category_id' => (int) $category->id]),
        );
        self::assertSame([1, 0], [$found($food), $found($travel)]);

        (new UpdateOffer())->handle($offer->id, ['category_ids' => [(int) $travel->id]], $tenant);
        self::assertSame([0, 1, 0], [$found($food), $found($travel), $found($foreign)]);

        try {
            (new UpdateOffer())->handle($offer->id, ['name' => 'Renamed', 'category_ids' => [(int) $foreign->id]], $tenant);
            self::fail('A category of another tenant must be refused.');
        } catch (OfferNotFound) {
            self::assertSame('Offer', $this->column($offer->id, 'name'));
            self::assertSame(1, $found($travel));
        }

        (new DeleteOffer())->handle($offer->id, $tenant);
        self::assertSame(0, (int) $this->database->fetchColumn('SELECT COUNT(*) FROM mkt_offers_offers_categories'));
        self::assertSame(1, (int) $this->database->fetchColumn('SELECT COUNT(*) FROM mkt_offers_offers'));
    }

    public function testListFiltersAndPages(): void
    {
        $partnerId = $this->createPartner();
        foreach (['C 100%', 'A', 'B'] as $name) {
            $this->createOffer(['name' => $name, 'partner_id' => $partnerId]);
        }
        $this->createOffer(['name' => 'Z', 'featured' => true]);
        $this->createOffer(['name' => 'Hidden', 'partner_id' => $this->createPartner(null, 'inactive')]);
        $names = static fn (array $filters): array => array_map(
            static fn ($offer) => $offer->name,
            (new ListAvailableOffers())->handle($filters),
        );

        self::assertSame(['Z', 'A', 'B', 'C 100%'], $names([]));
        self::assertSame(['B', 'C 100%'], $names(['page' => 2, 'per_page' => 2]));
        self::assertSame(['A', 'B', 'C 100%'], $names(['partner_id' => $partnerId]));
        self::assertSame(['C 100%'], $names(['search' => 'c 1']));
        self::assertSame(['Z'], $names(['featured' => true]));
    }

    public function testStatusChangesAndStatistics(): void
    {
        $offer = $this->createOffer(['status' => 'draft']);
        (new PublishOffer())->handle($offer->id);
        $receipt = $this->claimAction()->handle($offer->id, 'members', '7');
        $expired = $this->claimAction()->handle($offer->id, 'members', '8');
        $this->database->execute('UPDATE mkt_offers_redemptions SET expires_at = ? WHERE id = ?', ['2020-01-01 00:00:00', $expired->redemption->id]);

        self::assertNull($receipt->redemption->token_hash);
        self::assertSame('redeemed', (new RedeemOffer())->handle($receipt->token, 'members', '7')->status);
        self::assertSame('expired', (new RedeemOffer())->handle($expired->token, 'members', '8')->status);
        self::assertSame(
            ['total' => 2, 'claimed' => 0, 'redeemed' => 1, 'cancelled' => 0, 'expired' => 1],
            (new GetRedemptionStatistics())->handle($offer->id),
        );
        self::assertSame([1, 1], [(int) $this->column($offer->id, 'claimed_count'), (int) $this->column($offer->id, 'redeemed_count')]);

        (new ArchiveOffer())->handle($offer->id);
        self::assertSame('archived', $this->column($offer->id, 'status'));
    }

    public function testSavingAReturnedClaimKeepsItsToken(): void
    {
        $offer = $this->createOffer();
        $receipt = $this->claimAction()->handle($offer->id, 'members', '7');
        $receipt->redemption->fill(['metadata' => '{"note":1}']);
        $receipt->redemption->update();

        self::assertSame(hash('sha256', $receipt->token), $this->database->fetchColumn('SELECT token_hash FROM mkt_offers_redemptions'));
    }

    public function testPartnersAndCategoriesAreUpdatedWithinTheTenant(): void
    {
        $tenant = $this->tenant(1);
        $partner = Partner::create(['name' => 'Shop', 'tenant' => $tenant, 'email' => 'shop@example.com']);
        Partner::create(['name' => 'Taken', 'tenant' => $tenant]);
        Partner::create(['name' => 'Elsewhere', 'tenant' => $this->tenant(2)]);

        $updated = (new UpdatePartner())->handle((int) $partner->id, ['name' => 'New', 'email' => null, 'slug' => 'elsewhere'], $tenant);
        self::assertSame(['New', 'elsewhere'], [$updated->name, $updated->slug]);
        self::assertNull($this->database->fetchColumn('SELECT email FROM mkt_offers_partners WHERE id = ?', [$partner->id]));
        self::assertSame(
            ['New', 'Taken'],
            array_map(static fn ($item) => $item->name, (new ListPartners())->handle(['tenant' => $tenant])),
        );

        $category = Category::create(['name' => 'Food', 'tenant' => $tenant, 'position' => 4]);
        self::assertSame(0, (int) (new UpdateCategory())->handle((int) $category->id, ['position' => 0], $tenant)->position);

        try {
            (new UpdatePartner())->handle((int) $partner->id, ['name' => 'X'], $this->tenant(2));
            self::fail('Another tenant must not update the partner.');
        } catch (RuntimeException) {
            self::addToAssertionCount(1);
        }
        $this->expectException(InvalidArgumentException::class);
        (new UpdatePartner())->handle((int) $partner->id, ['slug' => 'taken'], $tenant);
    }

    public function testFailedInnerTransactionOnlyUndoesItsOwnChanges(): void
    {
        $offers = OffersModels::offers();
        $partnerId = $this->createPartner();
        $offers->transaction(function () use ($offers, $partnerId): void {
            $this->createOffer(['name' => 'Kept', 'partner_id' => $partnerId]);
            try {
                $offers->transaction(function () use ($partnerId): void {
                    $this->createOffer(['name' => 'Undone', 'partner_id' => $partnerId]);
                    throw new RuntimeException('Stop');
                });
            } catch (RuntimeException) {
            }
        });
        try {
            $offers->transaction(function () use ($partnerId): void {
                $this->createOffer(['name' => 'Undone too', 'partner_id' => $partnerId]);
                throw new RuntimeException('Stop');
            });
        } catch (RuntimeException) {
        }

        self::assertSame(['Kept'], array_column($this->database->fetchAll('SELECT name FROM mkt_offers_offers'), 'name'));
    }

    private function column(int $offerId, string $column): mixed
    {
        return $this->database->fetchColumn('SELECT ' . $column . ' FROM mkt_offers_offers WHERE id = ?', [$offerId]);
    }
}
