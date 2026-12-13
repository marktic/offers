<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Frontend\Controllers;

use DateTimeImmutable;
use DateTimeZone;
use Marktic\Offers\Offers\Models\Offer;
use Marktic\Offers\Offers\Types\OfferStatus;
use Marktic\Offers\Utility\OffersModels;
use Nip\Controllers\Response\ResponsePayload;

/**
 * @method ResponsePayload payload()
 *
 * This public listing intentionally exposes only presentation fields. Claim
 * and redemption actions are not provided here: host applications must use
 * authenticated, CSRF-protected routes, resolve subjects server-side, and
 * supply an eligibility policy to ClaimOffer.
 */
trait OffersControllerTrait
{
    use AbstractControllerTrait;

    public function index()
    {
        $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
        $offers = OffersModels::offers()->newQuery()
            ->where('status = ?', OfferStatus::Published->value)
            ->where('(valid_from IS NULL OR valid_from <= ?)', $now)
            ->where('(valid_until IS NULL OR valid_until >= ?)', $now)
            ->orderBy('featured DESC')
            ->orderBy('position')
            ->all();

        $items = [];
        /** @var Offer $offer */
        foreach ($offers as $offer) {
            $partner = $offer->partner;
            if ($partner === null || $partner->status !== 'active') {
                continue;
            }

            $items[] = [
                'name' => (string) $offer->name,
                'description' => $offer->description === null ? null : (string) $offer->description,
                'type' => (string) $offer->type,
            ];
        }

        $this->payload()->set('items', $items);
        $this->payload()->setView('index');

        return $this->payload();
    }
}
