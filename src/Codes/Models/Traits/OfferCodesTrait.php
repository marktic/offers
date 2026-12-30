<?php

declare(strict_types=1);

namespace Marktic\Offers\Codes\Models\Traits;

use Marktic\Offers\Utility\OffersModels;

trait OfferCodesTrait
{
    public const TABLE = 'mkt_offers_codes';
    public const CONTROLLER = 'mkt_offers-codes';

    public function getTable(): string
    {
        return $this->configuredTable(OffersModels::CODES, static::TABLE);
    }

    protected function initRelations(): void
    {
        parent::initRelations();

        $this->belongsTo('Offer', ['class' => get_class(OffersModels::offers()), 'fk' => 'offer_id']);
        $this->belongsTo('Redemption', ['class' => get_class(OffersModels::redemptions()), 'fk' => 'redemption_id']);
    }
}
