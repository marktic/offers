<?php

declare(strict_types=1);

use Marktic\Offers\Offers\Types\OfferStatus;
use Marktic\Offers\Utility\OffersModels;

$color = match ($item->status) {
    OfferStatus::Published->value => 'success',
    OfferStatus::Archived->value => 'secondary',
    default => 'warning',
};
?>
<span class="badge bg-<?= $color; ?>"><?= OffersModels::offers()->getLabel('status.' . $item->status); ?></span>
