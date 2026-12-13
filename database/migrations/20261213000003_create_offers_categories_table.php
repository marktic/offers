<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateOffersCategoriesTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('mkt_offers_categories', ['id' => false, 'primary_key' => 'id'])
            ->addColumn('id', 'biginteger', ['identity' => true, 'signed' => false])
            ->addColumn('uuid', 'string', ['limit' => 36])
            ->addColumn('name', 'string', ['limit' => 255])
            ->addColumn('slug', 'string', ['limit' => 255])
            ->addColumn('tenant_id', 'biginteger', ['signed' => false, 'null' => true, 'default' => null])
            ->addColumn('tenant', 'string', ['limit' => 255, 'null' => true, 'default' => null])
            ->addColumn('description', 'text', ['null' => true, 'default' => null])
            ->addColumn('status', 'string', ['limit' => 32, 'default' => 'active'])
            ->addColumn('position', 'integer', ['default' => 0])
            ->addColumn('metadata', 'text', ['null' => true, 'default' => null])
            ->addTimestamps()
            ->addIndex(['uuid'], ['unique' => true, 'name' => 'mkt_offers_categories_uuid_unique'])
            ->addIndex(['tenant_id', 'tenant'], ['name' => 'mkt_offers_categories_tenant_idx'])
            ->addIndex(['tenant_id', 'tenant', 'slug'], ['unique' => true, 'name' => 'mkt_offers_categories_tenant_slug_unique'])
            ->create();
    }
}
