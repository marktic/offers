<?php

declare(strict_types=1);
?>
<?= $this->load('/mkt_offers-offers/modules/item/delete-button', ['item' => $this->item]); ?>
<?= $this->load('AdminBase::/abstract/edit', ['delete' => false]); ?>
