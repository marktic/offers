<?php

declare(strict_types=1);

namespace Marktic\Offers\Offers\Models;

use ByTIC\MediaLibrary\HasMedia\HasMediaRecordsTrait;
use Marktic\Offers\AbstractBase\Models\OffersRepository;
use Marktic\Offers\Categories\Models\Categories;
use Marktic\Offers\Partners\Models\Partners;
use Marktic\Offers\Redemptions\Models\Redemptions;

class Offers extends OffersRepository
{
    use HasMediaRecordsTrait;

    public const TABLE = 'mkt_offers_offers';
    public const CONTROLLER = 'mkt_offers-offers';

    public function getTable(): string
    {
        return $this->configuredTable('offers', static::TABLE);
    }

    public function getModelNamespace(): string
    {
        return __NAMESPACE__;
    }

    protected function initRelations(): void
    {
        parent::initRelations();

        $this->hasMany('Redemptions', ['class' => Redemptions::class, 'fk' => 'offer_id']);
        $this->belongsTo('Partner', ['class' => Partners::class, 'fk' => 'partner_id']);
        $this->HABTM('Categories', [
            'class' => Categories::class,
            'table' => \Marktic\Offers\Utility\PackageConfig::tableName(
                \Marktic\Offers\Utility\OffersModels::OFFER_CATEGORIES,
                \Marktic\Offers\Utility\OffersModels::OFFER_CATEGORIES_TABLE,
            ),
            'fk' => 'offer_id',
            'pivotFK' => 'category_id',
        ]);
        $this->initRelationsMedia();
    }
}
