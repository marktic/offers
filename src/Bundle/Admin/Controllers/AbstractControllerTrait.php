<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Admin\Controllers;

use Marktic\Offers\AbstractBase\Models\Tenancy\TenantFilter;
use Marktic\Offers\Bundle\Base\Forms\FormModel;
use Marktic\Offers\Bundle\Base\Library\View\ViewUtility;
use Nip\Controllers\Response\ResponsePayload;
use Nip\Records\Record;
use Nip\View\View;

/**
 * @method ResponsePayload payload()
 */
trait AbstractControllerTrait
{
    use \Marktic\Offers\Bundle\Base\Controllers\AbstractControllerTrait {
        generateModelFormByController as protected generateOffersModelForm;
    }

    /**
     * The host record that owns the catalog, resolved server-side. Hosts with
     * more than one tenant must override this: null leaves the lists unscoped.
     */
    protected function getOffersTenantFromRequest(): ?Record
    {
        return null;
    }

    public function addNewModel()
    {
        $record = parent::addNewModel();
        $tenant = $this->getOffersTenantFromRequest();
        if ($tenant !== null && method_exists($record, 'populateFromTenant')) {
            $record->populateFromTenant($tenant);
        }

        return $record;
    }

    /** A record of another tenant can't be opened by guessing its id. */
    protected function checkItemAccess($item)
    {
        $tenant = $this->getOffersTenantFromRequest();
        if ($tenant !== null && !$this->belongsToOffersTenant($item, $tenant)) {
            return $this->dispatchAccessDeniedResponse();
        }

        return parent::checkItemAccess($item);
    }

    private function belongsToOffersTenant($item, Record $tenant): bool
    {
        $owner = method_exists($item, 'populateFromTenant') ? $item : $item->getOffer();

        return $owner
            && $owner->tenant === $tenant->getManager()->getMorphName()
            && (string) $owner->tenant_id === (string) $tenant->id;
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

    protected function registerViewPathsOffers(View $view): void
    {
        ViewUtility::registerViewPaths($view, 'admin');
    }
}
