<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Admin\Controllers;

use Marktic\Offers\Bundle\Admin\Forms\Categories\DetailsForm;

trait CategoriesControllerTrait
{
    use AbstractControllerTrait;

    protected function getModelFormClass($model, $action = null): string
    {
        return DetailsForm::class;
    }
}
