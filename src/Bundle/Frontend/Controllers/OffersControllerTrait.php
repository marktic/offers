<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Frontend\Controllers;

use DateTimeImmutable;
use DateTimeZone;
use Marktic\Offers\Offers\Models\Offer;
use Marktic\Offers\Redemptions\Actions\ListRedemptions;
use Marktic\Offers\Redemptions\Eligibility\RedemptionSubjectInterface;
use Marktic\Offers\Offers\Types\OfferStatus;
use Marktic\Offers\Offers\Types\OfferType;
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

    public function index(?Record $tenant = null)
    {
        $this->getRequest()->setAttribute('tenant', $tenant);
        $this->doModelsListing();
    }

    protected function newIndexQuery()
    {
        $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
        $offersTable = $this->getModelManager()->getTable();
        $partnersTable = OffersModels::partners()->getTable();

        return $this->getModelManager()->paramsToQuery([
            'where' => [
                ['status = ?', OfferStatus::Published->value],
                ['(valid_from IS NULL OR valid_from <= ?)', $now],
                ['(valid_until IS NULL OR valid_until >= ?)', $now],
                ['(max_claims IS NULL OR claimed_count < max_claims)'],
                ['(redemption_limit IS NULL OR redeemed_count < redemption_limit)'],
                [
                    '(type <> ? OR EXISTS (SELECT 1 FROM ' . OffersModels::codes()->getTable() . ' free_code'
                    . ' WHERE free_code.offer_id = ' . $offersTable . '.id AND free_code.redemption_id IS NULL))',
                    OfferType::UniqueCode,
                ],
                [
                    'EXISTS (SELECT 1 FROM ' . $partnersTable . ' partner WHERE partner.id = '
                    . $offersTable . '.partner_id AND partner.status = ? AND (('
                    . 'partner.tenant = ' . $offersTable . '.tenant AND partner.tenant_id = '
                    . $offersTable . '.tenant_id) OR (partner.tenant IS NULL AND '
                    . $offersTable . '.tenant IS NULL AND partner.tenant_id IS NULL AND '
                    . $offersTable . '.tenant_id IS NULL)))',
                    'active',
                ],
            ],
        ])
            ->orderBy('featured DESC, position ASC, name ASC');
    }

    public function show(string $slug, ?Record $tenant = null)
    {
        $this->getRequest()->setAttribute('tenant', $tenant);
        $manager = OffersModels::offers();
        $query = $manager->paramsToQuery([
            'where' => [
                ['slug = ?', $slug],
                ['status = ?', OfferStatus::Published->value],
                [
                    '(valid_from IS NULL OR valid_from <= ?)',
                    (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s'),
                ],
                [
                    '(valid_until IS NULL OR valid_until >= ?)',
                    (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s'),
                ],
            ],
        ]);
        $offer = $manager->findOneByQuery($this->filterQueryForRequest($manager, $query));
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
