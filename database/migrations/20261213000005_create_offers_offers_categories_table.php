<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateOffersOffersCategoriesTable extends AbstractMigration
{
    public function change(): void
    {
        if ($this->hasTable('mkt_offers_offers_categories')) {
            return;
        }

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
    }
}
