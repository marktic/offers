<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateOffersRedemptionsTable extends AbstractMigration
{
    public function change(): void
    {
        if ($this->hasTable('mkt_offers_redemptions')) {
            return;
        }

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
