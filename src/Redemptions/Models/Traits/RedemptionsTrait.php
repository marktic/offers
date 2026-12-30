<?php

declare(strict_types=1);

namespace Marktic\Offers\Redemptions\Models\Traits;

use Marktic\Offers\Utility\OffersModels;

trait RedemptionsTrait
{
    public const TABLE = 'mkt_offers_redemptions';
    public const CONTROLLER = 'mkt_offers-redemptions';

    public function getTable(): string
    {
        return $this->configuredTable('redemptions', static::TABLE);
    }

    protected function initRelations(): void
    {
        parent::initRelations();

        $this->belongsTo('Offer', ['class' => get_class(OffersModels::offers()), 'fk' => 'offer_id']);
    }
}
