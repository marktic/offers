<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Frontend\Controllers;

use ByTIC\Controllers\Behaviors\Models\HasModelLister;
use ByTIC\Controllers\Behaviors\HasRecordPaginator;
use Marktic\Offers\Bundle\Base\Library\View\ViewUtility;
use Nip\Controllers\Response\ResponsePayload;
use Nip\View\View;

/**
 * @method ResponsePayload payload()
 * @method \Nip\Records\RecordManager getModelManager()
 */
trait AbstractControllerTrait
{
    use \Marktic\Offers\Bundle\Base\Controllers\AbstractControllerTrait;
    use HasModelLister;
    use HasRecordPaginator;

    protected function registerViewPathsOffers(View $view): void
    {
        ViewUtility::registerViewPaths($view, 'frontend');
    }
}
