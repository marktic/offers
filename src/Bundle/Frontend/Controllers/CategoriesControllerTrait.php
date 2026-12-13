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
trait CategoriesControllerTrait
{
    use AbstractControllerTrait;

    public function index(?Record $tenant = null)
    {
        $query = OffersModels::categories()->newQuery()->where('status = ?', 'active');
        if ($tenant !== null) {
            $query->where('tenant = ?', $tenant->getManager()->getMorphName())
                ->where('tenant_id = ?', $tenant->id);
        }
        $items = $query->orderBy('position')->orderBy('name')->all();
        $this->payload()->set('items', $items);
        $this->payload()->setView('index');

        return $this->payload();
    }

    public function show(string $slug, ?Record $tenant = null)
    {
        $query = OffersModels::categories()->newQuery()
            ->where('slug = ?', $slug)
            ->where('status = ?', 'active');
        if ($tenant !== null) {
            $query->where('tenant = ?', $tenant->getManager()->getMorphName())
                ->where('tenant_id = ?', $tenant->id);
        }
        $categories = $query->all();
        $category = $categories[0] ?? null;
        $filters = ['category_id' => (int) ($category->id ?? 0)];
        if ($tenant !== null) {
            $filters['tenant'] = $tenant;
        }
        $items = $category === null ? [] : (new ListAvailableOffers())->handle($filters);
        $this->payload()->set('item', $category);
        $this->payload()->set('offers', $items);
        $this->payload()->setView('show');

        return $this->payload();
    }
}
