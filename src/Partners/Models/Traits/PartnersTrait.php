<?php

declare(strict_types=1);

namespace Marktic\Offers\Partners\Models\Traits;

use ByTIC\MediaLibrary\HasMedia\HasMediaRecordsTrait;
use Marktic\Offers\AbstractBase\Models\Tenancy\HasTenantRepository;
use Marktic\Offers\AbstractBase\Models\Tenancy\HasTenantRecords;
use Marktic\Offers\Utility\OffersModels;

trait PartnersTrait
{
    use HasMediaRecordsTrait;
    use HasTenantRepository;
    use HasTenantRecords;

    public const TABLE = 'mkt_offers_partners';
    public const CONTROLLER = 'mkt_offers-partners';

    public function getTable(): string
    {
        return $this->configuredTable('partners', static::TABLE);
    }

    protected function initRelations(): void
    {
        parent::initRelations();

        $this->initTenantRelation();
        $this->hasMany('Offers', ['class' => get_class(OffersModels::offers()), 'fk' => 'partner_id']);
        $this->initRelationsMedia();
    }
}
