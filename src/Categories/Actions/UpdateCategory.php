<?php

declare(strict_types=1);

namespace Marktic\Offers\Categories\Actions;

use Marktic\Offers\Categories\Models\Category;

class UpdateCategory extends AbstractCategoryAction
{
    public function handle(int $id, array $attributes): Category
    {
        return $this->updateRecord($id, $attributes);
    }
}
