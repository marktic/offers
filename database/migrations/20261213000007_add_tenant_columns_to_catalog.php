<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddTenantColumnsToCatalog extends AbstractMigration
{
    public function change(): void
    {
        foreach ([
            'mkt_offers_partners',
            'mkt_offers_categories',
            'mkt_offers_offers',
        ] as $tableName) {
            $table = $this->table($tableName);
            $changed = false;

            if (!$this->hasColumn($tableName, 'tenant_id')) {
                $table->addColumn('tenant_id', 'biginteger', ['signed' => false, 'null' => true, 'default' => null]);
                $changed = true;
            }
            if (!$this->hasColumn($tableName, 'tenant')) {
                $table->addColumn('tenant', 'string', ['limit' => 255, 'null' => true, 'default' => null]);
                $changed = true;
            }
            if (!$this->hasIndex($tableName, ['tenant_id', 'tenant'])) {
                $table->addIndex(['tenant_id', 'tenant'], ['name' => $tableName . '_tenant_idx']);
                $changed = true;
            }
            if ($this->hasIndex($tableName, ['slug'])) {
                $table->removeIndex(['slug']);
                $changed = true;
            }
            if (!$this->hasIndex($tableName, ['tenant_id', 'tenant', 'slug'])) {
                $table->addIndex(
                    ['tenant_id', 'tenant', 'slug'],
                    ['unique' => true, 'name' => $tableName . '_tenant_slug_unique'],
                );
                $changed = true;
            }

            if ($changed) {
                $table->update();
            }
        }
    }
}
