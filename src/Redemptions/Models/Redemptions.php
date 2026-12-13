<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Models;

use Marktic\Offers\AbstractBase\Models\OffersRepository;
use Marktic\Offers\Offers\Models\Offers;

class Redemptions extends OffersRepository
{
    public const TABLE = 'mkt_offers_redemptions';
    public const CONTROLLER = 'mkt_offers-redemptions';

    public function getTable(): string
    {
        return $this->configuredTable('redemptions', static::TABLE);
    }

    public function getModelNamespace(): string
    {
        return __NAMESPACE__;
    }

    protected function initRelations(): void
    {
        parent::initRelations();

        $this->belongsTo('Offer', ['class' => Offers::class, 'fk' => 'offer_id']);
    }
}
