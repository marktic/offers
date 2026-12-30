<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Offers;

use Marktic\Offers\Categories\Models\Categories;
use Marktic\Offers\Codes\Models\OfferCodes;
use Marktic\Offers\Offers\Models\Offers;
use Marktic\Offers\Partners\Models\Partners;
use Marktic\Offers\Redemptions\Models\Redemptions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Hosts find URLs, translations and repositories by these names. */
final class RepositoryNamesTest extends TestCase
{
    #[DataProvider('repositories')]
    public function testRepositoryUsesItsPublicName(string $class, string $name): void
    {
        $repository = (new \ReflectionClass($class))->newInstanceWithoutConstructor();

        self::assertSame($name, $repository->getController());
    }

    public static function repositories(): array
    {
        return [
            [Offers::class, 'mkt_offers-offers'],
            [Partners::class, 'mkt_offers-partners'],
            [Categories::class, 'mkt_offers-categories'],
            [Redemptions::class, 'mkt_offers-redemptions'],
            [OfferCodes::class, 'mkt_offers-codes'],
        ];
    }
}
