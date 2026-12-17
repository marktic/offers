<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Admin\Controllers;

use Marktic\Offers\Bundle\Admin\Forms\Offers\DetailsForm;

trait OffersControllerTrait
{
    use AbstractControllerTrait;

    protected function getModelFormClass($model, $action = null): string
    {
        return DetailsForm::class;
    }
}
