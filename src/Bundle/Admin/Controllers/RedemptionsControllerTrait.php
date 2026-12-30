<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Admin\Controllers;

use Marktic\Offers\Redemptions\Actions\ListRedemptions;
use Nip\Controllers\Response\ResponsePayload;

/**
 * @method ResponsePayload payload()
 */
trait RedemptionsControllerTrait
{
    use AbstractControllerTrait;

    public function index()
    {
        $tenant = $this->getOffersTenantFromRequest();
        $items = (new ListRedemptions())->handle($tenant !== null ? ['tenant' => $tenant] : []);
        $this->payload()->set('items', $items);
        $this->payload()->setView('index');

        return $this->payload();
    }
}
