<?php

declare(strict_types=1);
?>
<?= $this->load(
    'AdminBase::/abstract/edit',
    ['add' => true]
); ?>

<?= $this->load('MarkticOffers::/mkt_offers-partners/modules/item/images', ['item' => $this->item]); ?>
