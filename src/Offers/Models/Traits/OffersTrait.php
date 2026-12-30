<?php

declare(strict_types=1);

namespace Marktic\Offers\Offers\Models\Traits;

use Marktic\Offers\AbstractBase\Queries\SelectQuery;
use Marktic\Offers\Offers\Types\OfferStatus;
use Marktic\Offers\Offers\Types\OfferType;
use Marktic\Offers\Partners\Types\PartnerStatus;
use Marktic\Offers\Utility\OffersModels;
use Marktic\Offers\Utility\PackageConfig;
use Nip\Database\Query\AbstractQuery;
use Nip\Records\Record;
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

    /** Offers that can be claimed at the given UTC time, by anyone who is eligible. */
    public function newAvailableQuery(string $now): SelectQuery
    {
        return $this->newQuery()
            ->where('status = ?', OfferStatus::Published->value)
            ->where('partner_id IN ?', OffersModels::partners()->newQuery()
                ->setCols('id')
                ->where('status = ?', PartnerStatus::Active->value))
            ->where('valid_from IS NULL OR valid_from <= ?', $now)
            ->where('valid_until IS NULL OR valid_until >= ?', $now)
            ->where('max_claims IS NULL OR claimed_count < max_claims')
            ->where('redemption_limit IS NULL OR redeemed_count < redemption_limit')
            ->where('type <> ? OR id IN ?', [
                OfferType::UniqueCode,
                OffersModels::codes()->newQuery()->setCols('offer_id')->where('redemption_id IS NULL'),
            ]);
    }

    /** Ids of the offers in a category; with a tenant, only when the category is one of its own. */
    public function newCategoryQuery(int $categoryId, ?Record $tenant = null): AbstractQuery
    {
        $categories = OffersModels::categories();
        $category = $tenant === null
            ? $categories->newQuery()
            : $categories->newTenantQuery($tenant->getManager()->getMorphName(), $tenant->id);

        return $this->getRelation('Categories')
            ->getLinkQuery(false)
            ->setCols('offer_id')
            ->where('category_id IN ?', $category->setCols('id')->where('id = ?', $categoryId));
    }
}
