<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateOffersOffersTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('mkt_offers_offers', ['id' => false, 'primary_key' => 'id'])
            ->addColumn('id', 'biginteger', ['identity' => true, 'signed' => false])
            ->addColumn('tenant_id', 'biginteger', ['signed' => false, 'null' => true, 'default' => null])
            ->addColumn('tenant', 'string', ['limit' => 255, 'null' => true, 'default' => null])
            ->addColumn('uuid', 'string', ['limit' => 36])
            ->addColumn('partner_id', 'biginteger', ['signed' => false])
            ->addColumn('name', 'string', ['limit' => 255])
            ->addColumn('slug', 'string', ['limit' => 255])
            ->addColumn('description', 'text', ['null' => true, 'default' => null])
            ->addColumn('summary', 'string', ['limit' => 500, 'null' => true, 'default' => null])
            ->addColumn('type', 'string', ['limit' => 32, 'default' => 'discount_code'])
            ->addColumn('status', 'string', ['limit' => 32, 'default' => 'draft'])
            ->addColumn('code', 'string', ['limit' => 255, 'null' => true, 'default' => null])
            ->addColumn('url', 'string', ['limit' => 2048, 'null' => true, 'default' => null])
            ->addColumn('discount_type', 'string', ['limit' => 32, 'null' => true, 'default' => null])
            ->addColumn('discount_value', 'decimal', ['precision' => 12, 'scale' => 2, 'null' => true, 'default' => null])
            ->addColumn('currency', 'string', ['limit' => 3, 'null' => true, 'default' => null])
            ->addColumn('terms', 'text', ['null' => true, 'default' => null])
            ->addColumn('valid_from', 'datetime', ['null' => true, 'default' => null])
            ->addColumn('valid_until', 'datetime', ['null' => true, 'default' => null])
            ->addColumn('max_claims', 'biginteger', ['signed' => false, 'null' => true, 'default' => null])
            ->addColumn('redemption_limit', 'biginteger', ['signed' => false, 'null' => true, 'default' => null])
            ->addColumn('redemption_limit_per_user', 'biginteger', ['signed' => false, 'null' => true, 'default' => null])
            ->addColumn('claimed_count', 'biginteger', ['signed' => false, 'default' => 0])
            ->addColumn('redeemed_count', 'biginteger', ['signed' => false, 'default' => 0])
            ->addColumn('featured', 'boolean', ['default' => false])
            ->addColumn('position', 'integer', ['default' => 0])
            ->addColumn('eligibility', 'text')
            ->addColumn('metadata', 'text', ['null' => true, 'default' => null])
            ->addTimestamps()
            ->addIndex(['uuid'], ['unique' => true, 'name' => 'mkt_offers_offers_uuid_unique'])
            ->addIndex(['tenant_id', 'tenant'], ['name' => 'mkt_offers_offers_tenant_idx'])
            ->addIndex(['tenant_id', 'tenant', 'slug'], ['unique' => true, 'name' => 'mkt_offers_offers_tenant_slug_unique'])
            ->addIndex(['partner_id'], ['name' => 'mkt_offers_offers_partner_idx'])
            ->addIndex(['status', 'valid_from', 'valid_until'], ['name' => 'mkt_offers_offers_availability_idx'])
            ->addIndex(['featured', 'position'], ['name' => 'mkt_offers_offers_featured_idx'])
            ->addForeignKey('partner_id', 'mkt_offers_partners', 'id', [
                'delete' => 'RESTRICT',
                'update' => 'CASCADE',
            ])
            ->create();
    }
}
