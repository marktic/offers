<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Offers;

use InvalidArgumentException;
use Marktic\Offers\Tests\Support\DatabaseTestCase;

final class CreateOfferSlugTest extends DatabaseTestCase
{
    public function testSlugMadeFromTheNameIsNumberedPerTenant(): void
    {
        $slugs = [
            $this->createOffer(['name' => 'Same name'], $this->tenant(1))->slug,
            $this->createOffer(['name' => 'Same name'], $this->tenant(1))->slug,
            $this->createOffer(['name' => 'Same name'], $this->tenant(2))->slug,
        ];

        self::assertSame(['same-name', 'same-name-2', 'same-name'], $slugs);
    }

    public function testChosenSlugMustBeFree(): void
    {
        $this->createOffer(['slug' => 'taken'], $this->tenant(1));

        $this->expectException(InvalidArgumentException::class);
        $this->createOffer(['slug' => 'taken'], $this->tenant(1));
    }
}
