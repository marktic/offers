<?php

declare(strict_types=1);

namespace Marktic\Offers\Partners\Actions;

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
        return OffersModels::partners()->getModel();
    }

    protected function entityName(): string
    {
        return 'partner';
    }

    protected function partnerFields(): bool
    {
        return true;
    }
}
