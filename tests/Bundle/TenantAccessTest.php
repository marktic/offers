<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Bundle;

use Marktic\Offers\Bundle\Admin\Controllers\Async\OffersControllerTrait;
use Marktic\Offers\Tests\Support\DatabaseTestCase;
use Nip\Records\Record;

final class TenantAccessTest extends DatabaseTestCase
{
    public function testImageUploadsRefuseAnotherTenantsOffer(): void
    {
        $offer = $this->createOffer([], $this->tenant(1));

        self::assertTrue($this->controller($this->tenant(1))->canOpen($offer));
        self::assertFalse($this->controller($this->tenant(2))->canOpen($offer));
        self::assertTrue($this->controller(null)->canOpen($offer));
    }

    private function controller(?Record $tenant): object
    {
        return new class ($tenant) extends HostController {
            use OffersControllerTrait;

            public function __construct(private ?Record $tenant)
            {
            }

            public function canOpen(Record $item): bool
            {
                return $this->checkItemAccess($item);
            }

            protected function getOffersTenantFromRequest(): ?Record
            {
                return $this->tenant;
            }

            protected function assertMediaRequestProtected(): void
            {
            }

            public function setResponseValues($values)
            {
            }
        };
    }
}

/** The part of a host's controller that the traits build on. */
abstract class HostController
{
    protected function checkItemAccess($item)
    {
        return $item instanceof Record;
    }
}
