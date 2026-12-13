<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Frontend\Controllers;

use Marktic\Offers\Offers\Actions\ListAvailableOffers;
use Marktic\Offers\Utility\OffersModels;
use Nip\Controllers\Response\ResponsePayload;

/**
 * @method ResponsePayload payload()
 */
trait PartnersControllerTrait
{
    use AbstractControllerTrait;

    public function index()
    {
        $items = OffersModels::partners()->newQuery()
            ->where('status = ?', 'active')
            ->orderBy('name')
            ->all();
        $this->payload()->set('items', $items);
        $this->payload()->setView('index');

        return $this->payload();
    }

    public function show(string $slug)
    {
        $partners = OffersModels::partners()->newQuery()
            ->where('slug = ?', $slug)
            ->where('status = ?', 'active')
            ->all();
        $partner = $partners[0] ?? null;
        $items = $partner === null
            ? []
            : (new ListAvailableOffers())->handle(['partner_id' => (int) $partner->id]);
        $this->payload()->set('item', $partner);
        $this->payload()->set('offers', $items);
        $this->payload()->setView('show');

        return $this->payload();
    }
}
