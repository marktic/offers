<?php

declare(strict_types=1);

use Marktic\Offers\Partners\Models\Partner;
use Nip\Utility\EncodedHtmlString;

/** @var Partner $item */
?>
<tr>
    <td>
        <?php if ($item->getLogoUrl()) { ?>
            <img src="<?= EncodedHtmlString::encode($item->getLogoUrl()); ?>" alt="" height="32" class="me-2">
        <?php } ?>
        <a href="<?= $item->getURL(); ?>"><?= EncodedHtmlString::encode($item->name); ?></a>
    </td>
    <td><?= EncodedHtmlString::encode($item->website); ?></td>
    <td>
        <?= $this->load('/mkt_offers-partners/modules/item/status', ['item' => $item]); ?>
    </td>
</tr>
