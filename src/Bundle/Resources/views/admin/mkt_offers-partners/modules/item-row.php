<?php

declare(strict_types=1);

use Marktic\Offers\Partners\Models\Partner;
use Marktic\Offers\Utility\OffersModels;
use Nip\Utility\EncodedHtmlString;

/** @var Partner $item */
?>
<tr>
    <td>
        <?php if ($item->getLogoUrl()) { ?>
            <img src="<?= EncodedHtmlString::encode($item->getLogoUrl()); ?>" alt="" height="32" class="me-2">
        <?php } ?>
        <a href="<?= $item->getEditURL(); ?>"><?= EncodedHtmlString::encode($item->name); ?></a>
    </td>
    <td><?= EncodedHtmlString::encode($item->website); ?></td>
    <td>
        <span class="badge bg-<?= $item->isActive() ? 'success' : 'secondary'; ?>">
            <?= OffersModels::partners()->getLabel('status.' . $item->status); ?>
        </span>
    </td>
</tr>
