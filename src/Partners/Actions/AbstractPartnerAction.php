<?php

declare(strict_types=1);

namespace Marktic\Offers\Partners\Actions;

use Marktic\Offers\Offers\Models\Offers;
use Marktic\Offers\Partners\Models\Partner;
use Marktic\Offers\Partners\Models\Partners;
use Marktic\Offers\Utility\OffersModels;

abstract class AbstractPartnerAction extends AbstractCatalogAction
{
    protected function catalogTable(): string
    {
        return $this->table(OffersModels::PARTNERS, Partners::TABLE);
    }

    protected function modelClass(): string
    {
        return Partner::class;
    }

    protected function entityName(): string
    {
        return 'partner';
    }

    protected function referenceTable(): string
    {
        return $this->table(OffersModels::OFFERS, Offers::TABLE);
    }

    protected function referenceColumn(): string
    {
        return 'partner_id';
    }

    protected function partnerFields(): bool
    {
        return true;
    }
}
