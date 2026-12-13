<?php

declare(strict_types=1);

namespace Marktic\Offers\Categories\Actions;

class ListCategories extends AbstractCategoryAction
{
    /** @return \Marktic\Offers\Categories\Models\Category[] */
    public function handle(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        return $this->listRecords($filters, $limit, $offset);
    }
}
