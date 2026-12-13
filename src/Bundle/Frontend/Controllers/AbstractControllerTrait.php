<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Frontend\Controllers;

use Marktic\Offers\Bundle\Base\Library\View\ViewUtility;
use Nip\Controllers\Response\ResponsePayload;
use Nip\View\View;

/**
 * @method ResponsePayload payload()
 */
trait AbstractControllerTrait
{
    use \Marktic\Offers\Bundle\Base\Controllers\AbstractControllerTrait;

    protected function registerViewPathsOffers(View $view): void
    {
        ViewUtility::registerViewPaths($view, 'frontend');
    }
}
