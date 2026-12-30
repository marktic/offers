<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Tenancy;

use Marktic\Offers\Categories\Models\Category;
use Marktic\Offers\Offers\Models\Offer;
use Marktic\Offers\Partners\Models\Partner;
use Marktic\Offers\Tests\Support\TenantRecordManager;
use Nip\Records\Record;
use PHPUnit\Framework\TestCase;

final class TenantRecordTest extends TestCase
{
    public function testCatalogRecordsCanBePopulatedFromHostTenant(): void
    {
        $tenant = new Record();
        $tenant->id = 42;
        $tenant->setManager(new TenantRecordManager());

        foreach ([new Partner(), new Category(), new Offer()] as $record) {
            $record->populateFromTenant($tenant);

            self::assertSame(42, $record->tenant_id);
            self::assertSame('host-site', $record->tenant);
            // Only attributes are written to the database.
            self::assertSame(42, $record->getAttribute('tenant_id'));
            self::assertSame('host-site', $record->getAttribute('tenant'));
        }
    }
}
