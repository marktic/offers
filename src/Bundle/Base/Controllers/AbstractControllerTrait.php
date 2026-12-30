<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Base\Controllers;

use ByTIC\Controllers\Behaviors\HasForms;
use Marktic\Offers\Bundle\Base\Library\View\ViewUtility;
use Nip\Controllers\Response\ResponsePayload;
use Nip\View\View;

/**
 * @method ResponsePayload payload()
 */
trait AbstractControllerTrait
{
    use \Nip\Controllers\Traits\AbstractControllerTrait;
    use HasForms;

    public function registerViewPaths(View $view): void
    {
        parent::registerViewPaths($view);
        $this->registerViewPathsOffers($view);
    }

    protected function registerViewPathsOffers(View $view): void
    {
        ViewUtility::registerViewPaths($view);
    }
}
