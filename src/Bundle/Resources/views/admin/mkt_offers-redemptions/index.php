<?php

declare(strict_types=1);

?>
<?= $this->Flash()->render($this->controller); ?>

<div class="card">
    <?= $this->load('/mkt_offers-redemptions/modules/lists/claims', [
        'claims' => $this->items,
        'claimants' => $this->claimants,
        'showOffer' => true,
    ]); ?>
</div>
<?= $this->Paginator()->render(); ?>
