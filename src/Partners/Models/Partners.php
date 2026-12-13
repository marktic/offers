<?php

declare(strict_types=1);

namespace Marktic\Offers\Partners\Models;

use ByTIC\MediaLibrary\HasMedia\HasMediaRecordsTrait;
use Marktic\Offers\AbstractBase\Models\OffersRepository;
use Marktic\Offers\Offers\Models\Offers;

class Partners extends OffersRepository
{
    use HasMediaRecordsTrait;

    public const TABLE = 'mkt_offers_partners';
    public const CONTROLLER = 'mkt_offers-partners';

    public function getTable(): string
    {
        return $this->configuredTable('partners', static::TABLE);
    }

    public function getModelNamespace(): string
    {
        return __NAMESPACE__;
    }

    protected function initRelations(): void
    {
        parent::initRelations();

        $this->hasMany('Offers', ['class' => Offers::class, 'fk' => 'partner_id']);
        $this->initRelationsMedia();
    }
}
