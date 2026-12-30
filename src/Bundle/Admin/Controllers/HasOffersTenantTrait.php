<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Admin\Controllers;

use Nip\Records\Record;

/** Shared by the admin pages and their image uploads, so both refuse another tenant's records. */
trait HasOffersTenantTrait
{
    /**
     * The host record that owns the catalog, resolved server-side. Hosts with
     * more than one tenant must override this: null leaves the lists unscoped.
     */
    protected function getOffersTenantFromRequest(): ?Record
    {
        return null;
    }

    /**
     * A record of another tenant can't be opened by guessing its id. The caller
     * answers `false`, and only `false`, with an access denied response.
     */
    protected function checkItemAccess($item)
    {
        $tenant = $this->getOffersTenantFromRequest();
        if ($tenant !== null && !$this->belongsToOffersTenant($item, $tenant)) {
            return false;
        }

        return parent::checkItemAccess($item);
    }

    private function belongsToOffersTenant($item, Record $tenant): bool
    {
        $owner = method_exists($item, 'populateFromTenant') ? $item : $item->getOffer();

        return $owner
            && $owner->tenant === $tenant->getManager()->getMorphName()
            && (string) $owner->tenant_id === (string) $tenant->id;
    }
}
