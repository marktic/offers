<?php

declare(strict_types=1);

use Marktic\Offers\Partners\Models\Partner;
use Marktic\Offers\Utility\OffersModels;
use Nip\Utility\EncodedHtmlString;

/** @var Partner $item */
$item = $this->item;
$repository = OffersModels::partners();
$website = EncodedHtmlString::encode($item->website);
$isLink = preg_match('#^https?://#i', (string) $item->website) === 1;
?>
<div class="card">
    <div class="card-header d-flex align-items-center gap-3">
        <h4 class="card-title me-auto mb-0"><?= EncodedHtmlString::encode($item->name); ?></h4>
        <?= $this->load('/mkt_offers-partners/modules/item/status', ['item' => $item]); ?>
        <a href="<?= $item->getEditURL(); ?>" class="btn btn-sm btn-primary"><?= translator()->trans('edit'); ?></a>
    </div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3"><?= $repository->getLabel('website'); ?></dt>
            <dd class="col-sm-9">
                <?php if ($isLink) { ?>
                    <a href="<?= $website; ?>" target="_blank" rel="noopener"><?= $website; ?></a>
                <?php } else { ?>
                    <?= $website; ?>
                <?php } ?>
            </dd>
            <?php if ($item->description) { ?>
                <dt class="col-sm-3"><?= $repository->getLabel('description'); ?></dt>
                <dd class="col-sm-9"><?= nl2br((string) EncodedHtmlString::encode($item->description)); ?></dd>
            <?php } ?>
        </dl>
    </div>
</div>
