<?php

declare(strict_types=1);

namespace Marktic\Offers\Categories\Actions;

use Marktic\Offers\Categories\Models\Categories;
use Marktic\Offers\Partners\Actions\AbstractCatalogAction;
use Marktic\Offers\Utility\OffersModels;
use Nip\Records\RecordManager;

abstract class AbstractCategoryAction extends AbstractCatalogAction
{
    protected function repository(): Categories|RecordManager
    {
        return OffersModels::categories();
    }

    protected function entityName(): string
    {
        return 'category';
    }
}
