<?php

declare(strict_types=1);

namespace Marktic\Offers\Categories\Actions;

use Marktic\Offers\Categories\Models\Category;
use Nip\Records\Record;

class UpdateCategory extends AbstractCategoryAction
{
    public function handle(int $id, array $attributes, ?Record $tenant = null): Category
    {
        return $this->updateRecord($id, $attributes, $tenant);
    }
}
