<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Admin\Controllers;

use ByTIC\MediaLibraryModule\MediaModule;
use InvalidArgumentException;
use Marktic\Offers\Bundle\Admin\Forms\Offers\DetailsForm;
use Marktic\Offers\Codes\Actions\AddOfferCodes;
use Marktic\Offers\Codes\Actions\CountOfferCodes;
use Marktic\Offers\Codes\Actions\RemoveOfferCodes;
use Marktic\Offers\Codes\CodeList;
use Marktic\Offers\Offers\Actions\DeleteOffer;
use Marktic\Offers\Offers\Models\Offer;
use Marktic\Offers\Offers\Types\OfferType;
use Marktic\Offers\Redemptions\Exceptions\RedemptionStateException;
use Marktic\Offers\Utility\OffersModels;
use Nip\Utility\EncodedHtmlString;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * @method Offer getModelFromRequest($key = false)
 */
trait OffersControllerTrait
{
    use AbstractControllerTrait;

    protected function getModelFormClass($model, $action = null): string
    {
        return DetailsForm::class;
    }

    /** The offer with its codes, or with its claims when everyone shares one code. */
    public function view()
    {
        $offer = $this->getModelFromRequest();
        $url = $offer->getURL();
        $data = [];
        if ($offer->type === OfferType::UniqueCode) {
            $codes = $this->paginateQuery(
                OffersModels::codes(),
                OffersModels::codes()->paramsToQuery(['where' => [['offer_id = ?', $offer->id]]])
                    ->orderBy('redemption_id IS NULL, id'),
                $url,
            );
            $claims = [];
            foreach ($codes as $code) {
                if ($code->isClaimed()) {
                    $claims[(int) $code->redemption_id] = null;
                }
            }
            if ($claims !== []) {
                $found = OffersModels::redemptions()->findByParams(['where' => [['id IN ?', array_keys($claims)]]]);
                foreach ($found as $claim) {
                    $claims[(int) $claim->id] = $claim;
                }
            }
            $data = ['codes' => $codes, 'counts' => (new CountOfferCodes())->handle($offer)];
        } else {
            $claims = $this->paginateQuery(
                OffersModels::redemptions(),
                OffersModels::redemptions()->paramsToQuery(['where' => [['offer_id = ?', $offer->id]]])
                    ->orderBy('id DESC'),
                $url,
            );
        }

        // Loading these from the view is too late for the stylesheet.
        MediaModule::initAssets();
        $this->payload()->with($data + [
            'item' => $offer,
            'claims' => $claims,
            'claimants' => $this->offersClaimants(array_filter([...$claims])),
            'title' => EncodedHtmlString::encode($offer->name),
        ]);
        $this->setItemBreadcrumbs($offer);
    }

    public function addCodes(): void
    {
        $this->assertSameOriginPost();
        $offer = $this->getModelFromRequest();
        try {
            $result = (new AddOfferCodes())->handle(
                (int) $offer->id,
                $this->codesFromRequest(),
                $this->getOffersTenantFromRequest(),
            );
        } catch (InvalidArgumentException $exception) {
            $this->flashRedirect($exception->getMessage(), $offer->getURL(), 'error');

            return;
        }

        $this->flashRedirect(
            OffersModels::offers()->getMessage(
                'codes.added',
                ['added' => $result->added, 'skipped' => $result->skipped],
            ),
            $offer->getURL(),
            $result->added > 0 ? 'success' : 'info',
        );
    }

    public function removeCodes(): void
    {
        $this->assertSameOriginPost();
        $offer = $this->getModelFromRequest();
        $ids = array_filter(array_map('intval', $this->getRequest()->request->all('codes')), static fn ($id) => $id > 0);
        $removed = (new RemoveOfferCodes())->handle(
            (int) $offer->id,
            array_values($ids),
            $this->getOffersTenantFromRequest(),
        );

        $this->flashRedirect(
            OffersModels::offers()->getMessage('codes.removed', ['removed' => $removed]),
            $offer->getURL(),
            $removed > 0 ? 'success' : 'info',
        );
    }

    /** Claimed offers are kept, because the people who claimed them still need their codes. */
    public function delete()
    {
        $this->assertSameOriginPost();
        $offer = $this->getModelFromRequest();
        try {
            (new DeleteOffer())->handle((int) $offer->id, $this->getOffersTenantFromRequest());
        } catch (RedemptionStateException) {
            $this->flashRedirect(OffersModels::offers()->getMessage('delete.claimed'), $offer->getURL(), 'error');

            return;
        }

        $this->flashRedirect(OffersModels::offers()->getMessage('delete'), OffersModels::offers()->getURL());
    }

    private function codesFromRequest(): CodeList
    {
        $file = $this->getRequest()->files->get('codes_file');
        if ($file instanceof UploadedFile && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            if (!$file->isValid()) {
                throw new InvalidArgumentException($file->getErrorMessage());
            }

            return CodeList::fromCsv($file->getContent());
        }

        return CodeList::fromText((string) $this->getRequest()->request->get('codes', ''));
    }
}
