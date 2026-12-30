<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddLimitPeriodToOffersTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('mkt_offers_offers')
            ->addColumn('limit_period', 'string', [
                'limit' => 16,
                'null' => true,
                'default' => null,
                'after' => 'redemption_limit_per_user',
            ])
            ->update();
    }
}
