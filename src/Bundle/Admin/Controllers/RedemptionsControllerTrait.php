<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Admin\Controllers;

use Marktic\Offers\Utility\OffersModels;
use Nip\Controllers\Response\ResponsePayload;

/**
 * @method ResponsePayload payload()
 */
trait RedemptionsControllerTrait
{
    use AbstractControllerTrait;

    /** Claims of all the tenant's offers. */
    public function index()
    {
        $redemptions = OffersModels::redemptions();
        $query = $redemptions->paramsToQuery()->orderBy('id DESC');
        $tenant = $this->getOffersTenantFromRequest();
        if ($tenant !== null) {
            $offers = OffersModels::offers()->newTenantQuery($tenant->getManager()->getMorphName(), $tenant->id);
            $offers->setCols('id');
            $query->where('offer_id IN ?', $offers);
        }

        $claims = $this->paginateQuery($redemptions, $query, $redemptions->getURL());
        $claims->loadRelation('Offer');

        $this->payload()->with([
            'items' => $claims,
            'claimants' => $this->offersClaimants($claims),
            'title' => $redemptions->getLabel('title'),
        ]);
    }
}
