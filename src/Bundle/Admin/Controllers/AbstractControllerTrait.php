<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Admin\Controllers;

use Marktic\Offers\AbstractBase\Models\Tenancy\TenantFilter;
use Marktic\Offers\Bundle\Base\Forms\FormModel;
use Marktic\Offers\Bundle\Base\Library\View\ViewUtility;
use Nip\Controllers\Response\ResponsePayload;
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

    protected function registerViewPathsOffers(View $view): void
    {
        ViewUtility::registerViewPaths($view, 'admin');
    }
}
