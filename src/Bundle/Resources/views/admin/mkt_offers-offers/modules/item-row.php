<?php

declare(strict_types=1);

use Marktic\Offers\Offers\Actions\DescribeOffer;
use Marktic\Offers\Offers\Models\Offer;
use Nip\Utility\EncodedHtmlString;

/** @var Offer $item */
$description = DescribeOffer::for($item);
?>
<tr>
    <td>
        <a href="<?= $item->getURL(); ?>"><?= EncodedHtmlString::encode($item->name); ?></a>
        <div class="text-muted small"><?= EncodedHtmlString::encode($item->getPartner()?->name); ?></div>
    </td>
    <td><?= EncodedHtmlString::encode($item->getTypeLabel()); ?></td>
    <td><?= $this->load('/mkt_offers-offers/modules/item/audience', ['item' => $item]); ?></td>
    <td><?= EncodedHtmlString::encode($description->limit()); ?></td>
    <td><?= DescribeOffer::date($item->valid_until); ?></td>
    <td class="text-end"><?= (int) $item->claimed_count; ?></td>
    <td><?= $this->load('/mkt_offers-offers/modules/item/status', ['item' => $item]); ?></td>
</tr>
