<?php

declare(strict_types=1);

namespace Marktic\Offers\Categories\Actions;

class DeleteCategory extends AbstractCategoryAction
{
    public function handle(int $id): void
    {
        $this->deleteRecord($id);
    }
}
