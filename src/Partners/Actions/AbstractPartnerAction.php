<?php

declare(strict_types=1);

namespace Marktic\Offers\Partners\Actions;

use Marktic\Offers\Partners\Models\Partners;
use Marktic\Offers\Utility\OffersModels;
use Nip\Records\RecordManager;

abstract class AbstractPartnerAction extends AbstractCatalogAction
{
    protected function repository(): Partners|RecordManager
    {
        return OffersModels::partners();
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
