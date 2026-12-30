<?php

declare(strict_types=1);

use Marktic\Offers\Offers\Actions\DescribeOffer;
use Marktic\Offers\Redemptions\Models\Redemption;
use Marktic\Offers\Utility\OffersModels;
use Nip\Utility\EncodedHtmlString;

/** @var Redemption[] $claims */
$repository = OffersModels::redemptions();
?>
<?php if (count($claims) === 0) { ?>
    <div class="card-body"><?= $repository->getMessage('dnx'); ?></div>
    <?php return; ?>
<?php } ?>
<div class="table-responsive">
    <table class="table mb-0">
        <thead>
        <tr>
            <?php if ($showOffer) { ?>
                <th><?= $repository->getLabel('offer_id'); ?></th>
            <?php } ?>
            <th><?= OffersModels::offers()->getLabel('codes.member'); ?></th>
            <th><?= OffersModels::offers()->getLabel('codes.code'); ?></th>
            <th><?= $repository->getLabel('claimed_at'); ?></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($claims as $claim) { ?>
            <tr>
                <?php if ($showOffer) { ?>
                    <td>
                        <a href="<?= $claim->getOffer()->getURL(); ?>">
                            <?= EncodedHtmlString::encode($claim->getOffer()->name); ?>
                        </a>
                    </td>
                <?php } ?>
                <td>
                    <?= $this->load('/mkt_offers-redemptions/modules/item/claimant', [
                        'claim' => $claim,
                        'claimant' => $claimants[(int) $claim->id] ?? null,
                    ]); ?>
                </td>
                <td class="font-monospace"><?= EncodedHtmlString::encode($claim->code); ?></td>
                <td><?= DescribeOffer::date($claim->claimed_at, 'd.m.Y H:i'); ?></td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
</div>
