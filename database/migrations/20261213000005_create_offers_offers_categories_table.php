<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateOffersOffersCategoriesTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('mkt_offers_offers_categories', [
            'id' => false,
            'primary_key' => ['offer_id', 'category_id'],
        ])
            ->addColumn('offer_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('category_id', 'biginteger', ['signed' => false, 'null' => false])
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
