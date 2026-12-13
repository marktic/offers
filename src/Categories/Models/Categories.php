<?php

declare(strict_types=1);

namespace Marktic\Offers\Categories\Models;

use Marktic\Offers\AbstractBase\Models\OffersRepository;
use Marktic\Offers\Offers\Models\Offers;

class Categories extends OffersRepository
{
    public const TABLE = 'mkt_offers_categories';
    public const CONTROLLER = 'mkt_offers-categories';

    public function getTable(): string
    {
        return $this->configuredTable('categories', static::TABLE);
    }

    public function getModelNamespace(): string
    {
        return __NAMESPACE__;
    }

    protected function initRelations(): void
    {
        parent::initRelations();

        $this->HABTM('Offers', [
            'class' => Offers::class,
            'table' => \Marktic\Offers\Utility\PackageConfig::tableName(
                \Marktic\Offers\Utility\OffersModels::OFFER_CATEGORIES,
                \Marktic\Offers\Utility\OffersModels::OFFER_CATEGORIES_TABLE,
            ),
            'fk' => 'category_id',
            'pivotFK' => 'offer_id',
        ]);
    }
}
