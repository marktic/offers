<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Admin\Controllers;

use Marktic\Offers\Bundle\Admin\Forms\Partners\DetailsForm;
use Marktic\Offers\Partners\Models\Partner;
use Marktic\Offers\Utility\OffersModels;

/**
 * @method Partner getModelFromRequest($key = false)
 */
trait PartnersControllerTrait
{
    use AbstractControllerTrait;

    protected function getModelFormClass($model, $action = null): string
    {
        return DetailsForm::class;
    }

    protected function newIndexQuery()
    {
        return parent::newIndexQuery()->orderBy('name');
    }

    /** A partner's page is its form. */
    public function view()
    {
        $this->redirect($this->getModelFromRequest()->getEditURL());
    }

    public function delete()
    {
        $this->assertSameOriginPost();
        $partner = $this->getModelFromRequest();
        $offers = OffersModels::offers();
        if ($offers->findOneByParams(['where' => [['partner_id = ?', $partner->id]]])) {
            $this->flashRedirect(
                OffersModels::partners()->getMessage('delete.offers'),
                $partner->getEditURL(),
                'error',
            );

            return;
        }

        parent::delete();
    }
}
