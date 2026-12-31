<?php

declare(strict_types=1);
?>
<?= $this->Flash()->render($this->controller); ?>

<div class="row g-4">
    <div class="col-xl-8">
        <?= $this->load('/mkt_offers-partners/modules/panels/item-details'); ?>
    </div>
    <div class="col-xl-4">
        <?= $this->load('/mkt_offers-offers/modules/item/image-panels', ['controller' => 'mkt_offers-partners']); ?>
    </div>
</div>
