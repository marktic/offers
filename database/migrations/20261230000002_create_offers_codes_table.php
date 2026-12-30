<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateOffersCodesTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('mkt_offers_codes', ['id' => false, 'primary_key' => 'id'])
            ->addColumn('id', 'biginteger', ['identity' => true, 'signed' => false])
            ->addColumn('offer_id', 'biginteger', ['signed' => false, 'null' => false])
            // Codes that differ only in case or accents are different codes.
            ->addColumn('code', 'string', [
                'limit' => 191,
                'null' => false,
                'encoding' => 'utf8mb4',
                'collation' => 'utf8mb4_bin',
            ])
            ->addColumn('redemption_id', 'biginteger', ['signed' => false, 'null' => true, 'default' => null])
            ->addColumn('claimed_at', 'datetime', ['null' => true, 'default' => null])
            ->addTimestamps()
            ->addIndex(['offer_id', 'code'], ['unique' => true, 'name' => 'mkt_offers_codes_offer_code_unique'])
            ->addIndex(['redemption_id'], ['unique' => true, 'name' => 'mkt_offers_codes_redemption_unique'])
            ->addIndex(['offer_id', 'redemption_id'], ['name' => 'mkt_offers_codes_free_idx'])
            ->addForeignKey('offer_id', 'mkt_offers_offers', 'id', [
                'delete' => 'RESTRICT',
                'update' => 'CASCADE',
            ])
            ->addForeignKey('redemption_id', 'mkt_offers_redemptions', 'id', [
                'delete' => 'RESTRICT',
                'update' => 'CASCADE',
            ])
            ->create();
    }
}
