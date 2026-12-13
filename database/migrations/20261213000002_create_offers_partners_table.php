<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateOffersPartnersTable extends AbstractMigration
{
    public function change(): void
    {
        if ($this->hasTable('mkt_offers_partners')) {
            return;
        }

        $this->table('mkt_offers_partners', ['id' => false, 'primary_key' => 'id'])
            ->addColumn('id', 'biginteger', ['identity' => true, 'signed' => false])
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
            ->addIndex(['slug'], ['unique' => true, 'name' => 'mkt_offers_partners_slug_unique'])
            ->create();
    }
}
