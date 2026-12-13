<?php

declare(strict_types=1);

namespace Marktic\Offers\Offers\Models\Traits;

use Marktic\Offers\Utility\OffersModels;
use Marktic\Offers\Utility\PackageConfig;
use Marktic\Offers\AbstractBase\Models\Tenancy\HasTenantRepository;
use Marktic\Offers\AbstractBase\Models\Tenancy\HasTenantRecords;

trait OffersTrait
{
    use \ByTIC\MediaLibrary\HasMedia\HasMediaRecordsTrait;
    use HasTenantRepository;
    use HasTenantRecords;

    public const TABLE = 'mkt_offers_offers';
    public const CONTROLLER = 'mkt_offers-offers';

    public function getTable(): string
    {
        return $this->configuredTable('offers', static::TABLE);
    }

    protected function initRelations(): void
    {
        parent::initRelations();

        $this->initTenantRelation();
        $this->hasMany('Redemptions', ['class' => get_class(OffersModels::redemptions()), 'fk' => 'offer_id']);
        $this->belongsTo('Partner', ['class' => get_class(OffersModels::partners()), 'fk' => 'partner_id']);
        $this->HABTM('Categories', [
            'class' => get_class(OffersModels::categories()),
            'table' => PackageConfig::tableName(
                OffersModels::OFFER_CATEGORIES,
                OffersModels::OFFER_CATEGORIES_TABLE,
            ),
            'fk' => 'offer_id',
            'pivotFK' => 'category_id',
        ]);
        $this->initRelationsMedia();
    }
}
