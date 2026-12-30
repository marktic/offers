<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Admin\Controllers;

use ByTIC\MediaLibraryModule\MediaModule;
use Marktic\Offers\AbstractBase\Models\Tenancy\TenantFilter;
use Marktic\Offers\Bundle\Base\Forms\FormModel;
use Marktic\Offers\Bundle\Base\Library\View\ViewUtility;
use Marktic\Offers\Redemptions\Models\Redemption;
use Marktic\Offers\Utility\OffersModels;
use Marktic\Offers\Utility\SameOriginRequest;
use Nip\Controllers\Response\ResponsePayload;
use Nip\Records\Collections\Collection;
use Nip\Records\Record;
use Nip\Utility\EncodedHtmlString;
use Nip\View\View;

/**
 * @method ResponsePayload payload()
 */
trait AbstractControllerTrait
{
    use \Marktic\Offers\Bundle\Base\Controllers\AbstractControllerTrait {
        generateModelFormByController as protected generateOffersModelForm;
    }
    use HasOffersTenantTrait;

    public function addNewModel()
    {
        $record = parent::addNewModel();
        $tenant = $this->getOffersTenantFromRequest();
        if ($tenant !== null && method_exists($record, 'populateFromTenant')) {
            $record->populateFromTenant($tenant);
        }

        return $record;
    }

    protected function getRequestFilters($session = null)
    {
        $this->getRequest()->setAttribute(TenantFilter::NAME, $this->getOffersTenantFromRequest());

        return parent::getRequestFilters($session);
    }

    protected function generateModelFormByController($model, $action = null)
    {
        $form = $this->generateOffersModelForm($model, $action);
        if ($form instanceof FormModel) {
            $form->setTenant($this->getOffersTenantFromRequest());
        }

        return $form;
    }

    protected function generateModelName(): string
    {
        // The repositories can be found by controller name only after they are first used.
        OffersModels::offers();
        OffersModels::partners();
        OffersModels::redemptions();

        return parent::generateModelName();
    }

    public function edit()
    {
        parent::edit();

        // Loading these from the view is too late for the stylesheet.
        MediaModule::initAssets();
        $this->getView()->set('title', EncodedHtmlString::encode($this->getModelFromRequest()->getName()));
    }

    /**
     * The layout prints breadcrumbs and page titles as HTML, and offers keep names as plain text.
     */
    public function setItemBreadcrumbs($item = false)
    {
        $item = $item ?: $this->getModelFromRequest();
        $name = (string) EncodedHtmlString::encode($item->getName());

        $this->getView()->Breadcrumbs()->addItem($name, $item->getURL());
        $this->getView()->Meta()->prependTitle($name);
    }

    /** Changes are only accepted from the host's own pages. */
    protected function assertSameOriginPost(): void
    {
        if (!SameOriginRequest::isPost($this->getRequest())) {
            $this->dispatchAccessDeniedResponse();
        }
    }

    /**
     * Runs a query for the page in the URL and prepares the page links.
     */
    protected function paginateQuery($manager, $query, string $url): Collection
    {
        $paginator = $this->getRecordPaginator();
        $paginator->setPage(max(1, (int) $this->getRequest()->query->get('page', 1)));
        $this->getView()->Paginator()->setPaginator($paginator)->setURL($url);

        $paginator->paginate($query);
        $items = $manager->findByQuery($query);
        $paginator->count();

        return $items;
    }

    /**
     * The people who claimed, by redemption id, for their name and link. The
     * package doesn't know them, so without an override it shows their ids.
     *
     * @param iterable<Redemption> $redemptions
     * @return array<int, Record>
     */
    protected function offersClaimants(iterable $redemptions): array
    {
        return [];
    }

    protected function registerViewPathsOffers(View $view): void
    {
        ViewUtility::registerViewPaths($view, 'admin');
    }
}
