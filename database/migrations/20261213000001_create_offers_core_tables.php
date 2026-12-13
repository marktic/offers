<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateOffersCoreTables extends AbstractMigration
{
    public function change(): void
    {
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

        $this->table('mkt_offers_categories', ['id' => false, 'primary_key' => 'id'])
            ->addColumn('id', 'biginteger', ['identity' => true, 'signed' => false])
            ->addColumn('uuid', 'string', ['limit' => 36])
            ->addColumn('name', 'string', ['limit' => 255])
            ->addColumn('slug', 'string', ['limit' => 255])
            ->addColumn('description', 'text', ['null' => true, 'default' => null])
            ->addColumn('status', 'string', ['limit' => 32, 'default' => 'active'])
            ->addColumn('position', 'integer', ['default' => 0])
            ->addColumn('metadata', 'text', ['null' => true, 'default' => null])
            ->addTimestamps()
            ->addIndex(['uuid'], ['unique' => true, 'name' => 'mkt_offers_categories_uuid_unique'])
            ->addIndex(['slug'], ['unique' => true, 'name' => 'mkt_offers_categories_slug_unique'])
            ->create();

        $this->table('mkt_offers_offers', ['id' => false, 'primary_key' => 'id'])
            ->addColumn('id', 'biginteger', ['identity' => true, 'signed' => false])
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
            ->addIndex(['slug'], ['unique' => true, 'name' => 'mkt_offers_offers_slug_unique'])
            ->addIndex(['partner_id'], ['name' => 'mkt_offers_offers_partner_idx'])
            ->addIndex(['status', 'valid_from', 'valid_until'], ['name' => 'mkt_offers_offers_availability_idx'])
            ->addIndex(['featured', 'position'], ['name' => 'mkt_offers_offers_featured_idx'])
            ->addForeignKey('partner_id', 'mkt_offers_partners', 'id', [
                'delete' => 'RESTRICT',
                'update' => 'CASCADE',
            ])
            ->create();

        $this->table('mkt_offers_offers_categories', [
            'id' => false,
            'primary_key' => ['offer_id', 'category_id'],
        ])
            ->addColumn('offer_id', 'biginteger', ['signed' => false])
            ->addColumn('category_id', 'biginteger', ['signed' => false])
            ->addTimestamps()
            ->addForeignKey('offer_id', 'mkt_offers_offers', 'id', [
                'delete' => 'RESTRICT',
                'update' => 'CASCADE',
            ])
            ->addForeignKey('category_id', 'mkt_offers_categories', 'id', [
                'delete' => 'RESTRICT',
                'update' => 'CASCADE',
            ])
            ->create();

        $this->table('mkt_offers_redemptions', ['id' => false, 'primary_key' => 'id'])
            ->addColumn('id', 'biginteger', ['identity' => true, 'signed' => false])
            ->addColumn('uuid', 'string', ['limit' => 36])
            ->addColumn('offer_id', 'biginteger', ['signed' => false])
            ->addColumn('subject_type', 'string', ['limit' => 100])
            ->addColumn('subject_id', 'string', ['limit' => 191])
            ->addColumn('token_hash', 'string', ['limit' => 64])
            ->addColumn('code', 'string', ['limit' => 255, 'null' => true, 'default' => null])
            ->addColumn('status', 'string', ['limit' => 32, 'default' => 'claimed'])
            ->addColumn('claimed_at', 'datetime')
            ->addColumn('redeemed_at', 'datetime', ['null' => true, 'default' => null])
            ->addColumn('expires_at', 'datetime', ['null' => true, 'default' => null])
            ->addColumn('cancelled_at', 'datetime', ['null' => true, 'default' => null])
            ->addColumn('metadata', 'text', ['null' => true, 'default' => null])
            ->addTimestamps()
            ->addIndex(['uuid'], ['unique' => true, 'name' => 'mkt_offers_redemptions_uuid_unique'])
            ->addIndex(['token_hash'], ['unique' => true, 'name' => 'mkt_offers_redemptions_token_unique'])
            ->addIndex(['offer_id', 'status'], ['name' => 'mkt_offers_redemptions_offer_status_idx'])
            ->addIndex(['offer_id', 'subject_type', 'subject_id'], ['name' => 'mkt_offers_redemptions_subject_idx'])
            ->addForeignKey('offer_id', 'mkt_offers_offers', 'id', [
                'delete' => 'RESTRICT',
                'update' => 'CASCADE',
            ])
            ->create();
    }
}
