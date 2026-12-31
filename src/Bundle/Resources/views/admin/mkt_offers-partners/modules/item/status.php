<?php

declare(strict_types=1);

use Marktic\Offers\Partners\Models\Partner;
use Marktic\Offers\Utility\OffersModels;

/** @var Partner $item */
?>
<span class="badge bg-<?= $item->isActive() ? 'success' : 'secondary'; ?>">
    <?= OffersModels::partners()->getLabel('status.' . $item->status); ?>
</span>
