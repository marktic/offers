<?php

declare(strict_types=1);

namespace Marktic\Offers\Categories\Models\Traits;

use Marktic\Offers\AbstractBase\Models\Tenancy\HasTenantRepository;
use Marktic\Offers\AbstractBase\Models\Tenancy\HasTenantRecords;
use Marktic\Offers\Utility\OffersModels;
use Marktic\Offers\Utility\PackageConfig;

trait CategoriesTrait
{
    use HasTenantRepository;
    use HasTenantRecords;

    public const TABLE = 'mkt_offers_categories';
    public const CONTROLLER = 'mkt_offers-categories';

    public function getTable(): string
    {
        return $this->configuredTable('categories', static::TABLE);
    }

    protected function initRelations(): void
    {
        parent::initRelations();

        $this->initTenantRelation();
        $this->HABTM('Offers', [
            'class' => get_class(OffersModels::offers()),
            'table' => PackageConfig::tableName(
                OffersModels::OFFER_CATEGORIES,
                OffersModels::OFFER_CATEGORIES_TABLE,
            ),
            'fk' => 'category_id',
            'pivotFK' => 'offer_id',
        ]);
    }
}
