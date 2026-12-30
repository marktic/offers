<?php

declare(strict_types=1);

namespace Marktic\Offers\Categories\Actions;

use Marktic\Offers\Categories\Models\Categories;
use Marktic\Offers\Categories\Models\Category;
use Marktic\Offers\Partners\Actions\AbstractCatalogAction;
use Marktic\Offers\Utility\OffersModels;

abstract class AbstractCategoryAction extends AbstractCatalogAction
{
    protected function catalogTable(): string
    {
        return $this->table(OffersModels::CATEGORIES, Categories::TABLE);
    }

    protected function modelClass(): string
    {
        return OffersModels::categories()->getModel();
    }

    protected function entityName(): string
    {
        return 'category';
    }

}
