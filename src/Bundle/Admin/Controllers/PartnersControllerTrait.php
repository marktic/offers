<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Admin\Controllers;

use ByTIC\MediaLibraryModule\MediaModule;
use Marktic\Offers\Bundle\Admin\Forms\Partners\DetailsForm;
use Marktic\Offers\Partners\Models\Partner;
use Marktic\Offers\Utility\OffersModels;
use Nip\Utility\EncodedHtmlString;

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

    /** The partner with its logos. */
    public function view()
    {
        $partner = $this->getModelFromRequest();

        // Loading these from the view is too late for the stylesheet.
        MediaModule::initAssets();
        $this->payload()->with([
            'item' => $partner,
            'title' => EncodedHtmlString::encode($partner->name),
        ]);
        $this->setItemBreadcrumbs($partner);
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
