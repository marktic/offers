<?php

declare(strict_types=1);

/**
 * Image panels for a narrow column, with upload, delete and choosing the main image.
 *
 * @var string $controller mkt_offers-offers or mkt_offers-partners
 */
?>
<style>
    .mkt-offers-images .gallery .row > * {
        width: 50%;
    }

    .mkt-offers-images .gallery .btn .d-lg-inline {
        display: none !important;
    }
</style>

<div class="mkt-offers-images d-grid gap-4">
    <?= $this->load('/' . $controller . '/modules/item/images', ['item' => $this->item]); ?>
</div>
