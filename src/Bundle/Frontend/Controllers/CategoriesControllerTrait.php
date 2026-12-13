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
        $this->getRequest()->setAttribute('tenant', $tenant);
        $this->doModelsListing();
    }

    protected function newIndexQuery()
    {
        return $this->getModelManager()
            ->paramsToQuery(['where' => [['status = ?', 'active']]])
            ->orderBy('position')
            ->orderBy('name');
    }

    public function show(string $slug, ?Record $tenant = null)
    {
        $this->getRequest()->setAttribute('tenant', $tenant);
        $this->getRequestFilters();
        $manager = OffersModels::categories();
        $query = $manager->paramsToQuery([
            'where' => [
                ['slug = ?', $slug],
                ['status = ?', 'active'],
            ],
        ]);
        $category = $manager->findOneByQuery($manager->filter($query));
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
