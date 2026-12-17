<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateOffersPartnersTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('mkt_offers_partners', ['id' => false, 'primary_key' => 'id'])
            ->addColumn('id', 'biginteger', ['identity' => true, 'signed' => false])
            ->addColumn('tenant_id', 'biginteger', ['signed' => false, 'null' => true, 'default' => null])
            ->addColumn('tenant', 'string', ['limit' => 255, 'null' => true, 'default' => null])
            ->addColumn('uuid', 'string', ['limit' => 36])
            ->addColumn('name', 'string', ['limit' => 255])
            ->addColumn('slug', 'string', ['limit' => 255])
            ->addColumn('description', 'text', ['null' => true, 'default' => null])
            ->addColumn('email', 'string', ['limit' => 255, 'null' => true, 'default' => null])
            ->addColumn('url', 'string', ['limit' => 2048, 'null' => true, 'default' => null])
            ->addColumn('website', 'string', ['limit' => 2048, 'null' => true, 'default' => null])
            ->addColumn('status', 'string', ['limit' => 32, 'default' => 'active'])
            ->addColumn('metadata', 'text', ['null' => true, 'default' => null])
            ->addTimestamps()
            ->addIndex(['uuid'], ['unique' => true, 'name' => 'mkt_offers_partners_uuid_unique'])
            ->addIndex(['tenant_id', 'tenant'], ['name' => 'mkt_offers_partners_tenant_idx'])
            ->addIndex(['tenant_id', 'tenant', 'slug'], ['unique' => true, 'name' => 'mkt_offers_partners_tenant_slug_unique'])
            ->create();
    }
}
