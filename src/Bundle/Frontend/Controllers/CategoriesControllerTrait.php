<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Frontend\Controllers;

use Marktic\Offers\Offers\Actions\ListAvailableOffers;
use Marktic\Offers\Utility\OffersModels;
use Nip\Controllers\Response\ResponsePayload;

/**
 * @method ResponsePayload payload()
 */
trait CategoriesControllerTrait
{
    use AbstractControllerTrait;

    public function index()
    {
        $items = OffersModels::categories()->newQuery()
            ->where('status = ?', 'active')
            ->orderBy('position')
            ->orderBy('name')
            ->all();
        $this->payload()->set('items', $items);
        $this->payload()->setView('index');

        return $this->payload();
    }

    public function show(string $slug)
    {
        $categories = OffersModels::categories()->newQuery()
            ->where('slug = ?', $slug)
            ->where('status = ?', 'active')
            ->all();
        $category = $categories[0] ?? null;
        $items = $category === null
            ? []
            : (new ListAvailableOffers())->handle(['category_id' => (int) $category->id]);
        $this->payload()->set('item', $category);
        $this->payload()->set('offers', $items);
        $this->payload()->setView('show');

        return $this->payload();
    }
}
