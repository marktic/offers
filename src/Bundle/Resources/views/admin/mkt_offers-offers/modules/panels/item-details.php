<?php

declare(strict_types=1);

use Marktic\Offers\Offers\Actions\DescribeOffer;
use Marktic\Offers\Offers\Models\Offer;
use Marktic\Offers\Offers\Types\OfferType;
use Marktic\Offers\Utility\OffersModels;
use Nip\Utility\EncodedHtmlString;

/** @var Offer $item */
$item = $this->item;
$repository = OffersModels::offers();
$description = DescribeOffer::for($item);
$counts = $this->counts;
$stats = $counts
    ? ['codes.total' => $counts->total, 'codes.claimed' => $counts->claimed, 'codes.free' => $counts->free()]
    : ['claimed_count' => (int) $item->claimed_count];
$details = [
    $repository->getLabel('partner_id') => EncodedHtmlString::encode($item->getPartner()?->name),
    $repository->getLabel('audience') => $this->load('/mkt_offers-offers/modules/item/audience', ['item' => $item], true),
    $repository->getLabel('redemption_limit_per_user') => EncodedHtmlString::encode($description->limit()),
    $repository->getLabel('valid_until') => EncodedHtmlString::encode($description->validUntil()),
];
if ($item->type !== OfferType::UniqueCode && $item->code) {
    $details[$repository->getLabel('code')] = EncodedHtmlString::encode($item->code);
}
?>
<div class="card">
    <div class="card-header d-flex align-items-center gap-3">
        <h4 class="card-title me-auto mb-0"><?= EncodedHtmlString::encode($item->name); ?></h4>
        <?= $this->load('/mkt_offers-offers/modules/item/status', ['item' => $item]); ?>
        <a href="<?= $item->getEditURL(); ?>" class="btn btn-sm btn-primary"><?= translator()->trans('edit'); ?></a>
    </div>
    <div class="card-body d-grid gap-4">
        <div class="row g-3">
            <?php foreach ($stats as $label => $value) { ?>
                <div class="col-4">
                    <div class="fs-2 fw-bold"><?= $value; ?></div>
                    <div class="text-muted"><?= $repository->getLabel($label); ?></div>
                </div>
            <?php } ?>
        </div>
        <dl class="row mb-0">
            <?php foreach ($details as $label => $value) { ?>
                <dt class="col-sm-3"><?= $label; ?></dt>
                <dd class="col-sm-9"><?= $value; ?></dd>
            <?php } ?>
        </dl>
    </div>
</div>
