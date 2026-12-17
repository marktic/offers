<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Frontend\Controllers;

use ByTIC\Controllers\Behaviors\Models\HasModelLister;
use ByTIC\Controllers\Behaviors\HasRecordPaginator;
use Marktic\Offers\Bundle\Base\Library\View\ViewUtility;
use Nip\Controllers\Response\ResponsePayload;
use Nip\Records\Filters\FilterManager;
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

    protected function getRequestFilters($session = null)
    {
        return $this->createRequestFilterSession($this->getModelManager(), $session);
    }

    protected function createRequestFilterSession($manager, $session = null)
    {
        $filterManager = $manager->getFilterManager();
        $filterManager->setRequest($this->getRequest());

        return $filterManager->createSession(
            $this->getRequest(),
            $session ?? FilterManager::DEFAULT_SESSION,
        );
    }

    protected function filterQueryForRequest($manager, $query)
    {
        $session = $this->createRequestFilterSession($manager);

        return $manager->getFilterManager()->filterQuery($query, $session->getName());
    }

    protected function registerViewPathsOffers(View $view): void
    {
        ViewUtility::registerViewPaths($view, 'frontend');
    }
}
