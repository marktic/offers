<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Frontend\Controllers;

use Marktic\Offers\Offers\Actions\ListAvailableOffers;
use Marktic\Offers\Utility\OffersModels;
use Nip\Controllers\Response\ResponsePayload;
use Nip\Records\Record;

/**
 * @method ResponsePayload payload()
 */
trait PartnersControllerTrait
{
    use AbstractControllerTrait;

    public function index(?Record $tenant = null)
    {
        $query = OffersModels::partners()->newQuery()->where('status = ?', 'active');
        if ($tenant !== null) {
            $query->where('tenant = ?', $tenant->getManager()->getMorphName())
                ->where('tenant_id = ?', $tenant->id);
        }
        $items = $query->orderBy('name')->all();
        $this->payload()->set('items', $items);
        $this->payload()->setView('index');

        return $this->payload();
    }

    public function show(string $slug, ?Record $tenant = null)
    {
        $query = OffersModels::partners()->newQuery()
            ->where('slug = ?', $slug)
            ->where('status = ?', 'active');
        if ($tenant !== null) {
            $query->where('tenant = ?', $tenant->getManager()->getMorphName())
                ->where('tenant_id = ?', $tenant->id);
        }
        $partners = $query->all();
        $partner = $partners[0] ?? null;
        $filters = ['partner_id' => (int) ($partner->id ?? 0)];
        if ($tenant !== null) {
            $filters['tenant'] = $tenant;
        }
        $items = $partner === null ? [] : (new ListAvailableOffers())->handle($filters);
        $this->payload()->set('item', $partner);
        $this->payload()->set('offers', $items);
        $this->payload()->setView('show');

        return $this->payload();
    }
}
