<?php

declare(strict_types=1);

namespace Marktic\Offers\Categories\Actions;

use Nip\Records\Record;

class DeleteCategory extends AbstractCategoryAction
{
    public function handle(int $id, ?Record $tenant = null): void
    {
        $this->deleteRecord($id, $tenant);
    }
}
