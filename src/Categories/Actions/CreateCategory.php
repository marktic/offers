<?php

declare(strict_types=1);

namespace Marktic\Offers\Categories\Actions;

use Marktic\Offers\Categories\Models\Category;

class CreateCategory extends AbstractCategoryAction
{
    public function handle(array $attributes): Category
    {
        return $this->createRecord($attributes);
    }
}
