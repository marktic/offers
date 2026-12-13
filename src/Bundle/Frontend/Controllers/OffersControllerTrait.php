<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Frontend\Controllers;

use DateTimeImmutable;
use DateTimeZone;
use Marktic\Offers\Offers\Models\Offer;
use Marktic\Offers\Redemptions\Actions\ListRedemptions;
use Marktic\Offers\Redemptions\Eligibility\RedemptionSubjectInterface;
use Marktic\Offers\Offers\Types\OfferStatus;
use Marktic\Offers\Utility\OffersModels;
use Nip\Records\Record;
use Nip\Controllers\Response\ResponsePayload;
use RuntimeException;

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

    private ?Record $listingTenant = null;

    public function index(?Record $tenant = null)
    {
        $this->listingTenant = $tenant;
        $this->getRequest()->setAttribute('tenant', $tenant);
        $this->doModelsListing();
        $this->payload()->setView('index');

        return $this->payload();
    }

    protected function newIndexQuery()
    {
        $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
        $offersTable = $this->getModelManager()->getTable();
        $partnersTable = OffersModels::partners()->getTable();
        $partnerCondition = 'partner.status = ?';
        if ($this->listingTenant !== null) {
            $partnerCondition .= ' AND partner.tenant = ' . $offersTable . '.tenant'
                . ' AND partner.tenant_id = ' . $offersTable . '.tenant_id';
        }

        return $this->getModelManager()->newQuery()
            ->where('status = ?', OfferStatus::Published->value)
            ->where('(valid_from IS NULL OR valid_from <= ?)', $now)
            ->where('(valid_until IS NULL OR valid_until >= ?)', $now)
            ->where('(max_claims IS NULL OR claimed_count < max_claims)')
            ->where('(redemption_limit IS NULL OR redeemed_count < redemption_limit)')
            ->where(
                'EXISTS (SELECT 1 FROM ' . $partnersTable . ' partner WHERE partner.id = '
                    . $offersTable . '.partner_id AND ' . $partnerCondition . ')',
                'active',
            )
            ->orderBy('featured DESC, position ASC, name ASC');
    }

    protected function indexFindItems($query)
    {
        $offers = $this->getModelManager()->findByQuery($query);
        $this->getRecordPaginator()->count();
        $items = [];
        /** @var Offer $offer */
        foreach ($offers as $offer) {
            $partner = $offer->partner;
            if ($partner === null) {
                continue;
            }

            $items[] = [
                'name' => (string) $offer->name,
                'slug' => (string) $offer->slug,
                'summary' => (string) ($offer->summary ?: $offer->description),
                'type' => (string) $offer->type,
                'type_label' => $offer->getTypeLabel(),
                'featured' => (bool) $offer->featured,
                'cover_url' => $offer->getCoverUrl(),
                'valid_until' => $offer->valid_until,
                'partner_name' => (string) $partner->name,
                'partner_logo_url' => $partner->getLogoUrl(),
            ];
        }

        return $items;
    }

    public function show(string $slug, ?Record $tenant = null)
    {
        $query = OffersModels::offers()->newQuery()
            ->where('slug = ?', $slug)
            ->where('status = ?', OfferStatus::Published->value)
            ->where('(valid_from IS NULL OR valid_from <= ?)', (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s'))
            ->where('(valid_until IS NULL OR valid_until >= ?)', (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s'));
        if ($tenant !== null) {
            $query->where('tenant = ?', $tenant->getManager()->getMorphName())
                ->where('tenant_id = ?', $tenant->id);
        }
        $offers = $query->all();
        $offer = $offers[0] ?? null;
        if (
            $offer !== null
            && (
                !$offer->partner
                || !$offer->partner->isActive()
                || !$offer->isAvailable()
                || ($tenant !== null && (
                    $offer->tenant !== $tenant->getManager()->getMorphName()
                    || (string) $offer->tenant_id !== (string) $tenant->id
                    || $offer->partner->tenant !== $offer->tenant
                    || (string) $offer->partner->tenant_id !== (string) $offer->tenant_id
                ))
            )
        ) {
            $offer = null;
        }

        $gallery = [];
        if ($offer instanceof Offer) {
            foreach ($offer->getGallery() as $media) {
                $gallery[] = $media->getFullUrl('thumb');
            }
        }
        $this->payload()->set('item', $offer);
        $this->payload()->set('gallery', $gallery);
        $this->payload()->setView('show');

        return $this->payload();
    }

    public function myBenefits()
    {
        if (!function_exists('app')) {
            throw new RuntimeException('The host must resolve an authenticated redemption subject.');
        }
        $subject = \app(RedemptionSubjectInterface::class);
        if (!$subject instanceof RedemptionSubjectInterface) {
            throw new RuntimeException('The host must resolve an authenticated redemption subject.');
        }

        $items = (new ListRedemptions())->handle([
            'subject_type' => $subject->getSubjectType(),
            'subject_id' => $subject->getSubjectId(),
        ]);
        $this->payload()->set('items', $items);
        $this->payload()->setView('my-benefits');

        return $this->payload();
    }
}
