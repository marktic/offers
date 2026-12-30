<?php

declare(strict_types=1);

use Marktic\Offers\Utility\OffersModels;
?>
<div class="card">
    <div class="card-header">
        <h4 class="card-title"><?= OffersModels::redemptions()->getLabel('title'); ?></h4>
    </div>
    <?= $this->load('/mkt_offers-redemptions/modules/lists/claims', [
        'claims' => $this->claims,
        'claimants' => $this->claimants,
        'showOffer' => false,
    ]); ?>
</div>
