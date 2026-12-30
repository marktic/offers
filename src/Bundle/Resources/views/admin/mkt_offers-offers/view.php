<?php

declare(strict_types=1);

use Marktic\Offers\Offers\Types\OfferType;

$panel = $this->item->type === OfferType::UniqueCode ? 'item-codes' : 'item-claims';
?>
<?= $this->Flash()->render($this->controller); ?>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="d-grid gap-4">
            <?= $this->load('/mkt_offers-offers/modules/panels/item-details'); ?>
            <?= $this->load('/mkt_offers-offers/modules/panels/' . $panel); ?>
            <div><?= $this->Paginator()->render(); ?></div>
        </div>
    </div>
    <div class="col-xl-4">
        <?= $this->load('/mkt_offers-offers/modules/item/image-panels', ['controller' => 'mkt_offers-offers']); ?>
    </div>
</div>
