<?php

declare(strict_types=1);

use Marktic\Offers\Offers\Actions\DescribeOffer;
use Marktic\Offers\Utility\OffersModels;
use Nip\Utility\EncodedHtmlString;

$item = $this->item;
$repository = OffersModels::offers();
$claims = $this->claims;
$claimants = $this->claimants;
$hasFree = false;
?>
<div class="card">
    <div class="card-header">
        <h4 class="card-title"><?= $repository->getLabel('codes.add'); ?></h4>
    </div>
    <form class="card-body d-grid gap-3" method="post" enctype="multipart/form-data"
          action="<?= $item->compileURL('addCodes'); ?>">
        <div>
            <label class="form-label" for="offer-codes"><?= $repository->getLabel('codes.paste'); ?></label>
            <textarea class="form-control font-monospace" id="offer-codes" name="codes" rows="5"></textarea>
        </div>
        <div>
            <label class="form-label" for="offer-codes-file"><?= $repository->getLabel('codes.file'); ?></label>
            <input class="form-control" type="file" id="offer-codes-file" name="codes_file" accept=".csv,.txt,text/csv,text/plain">
        </div>
        <p class="text-muted mb-0"><?= $repository->getMessage('codes.help'); ?></p>
        <div><button type="submit" class="btn btn-primary"><?= $repository->getLabel('codes.add'); ?></button></div>
    </form>
</div>

<form class="card" method="post" action="<?= $item->compileURL('removeCodes'); ?>"
      onsubmit="return confirm(this.dataset.confirm);"
      data-confirm="<?= translator()->trans('general.messages.confirm'); ?>">
    <div class="card-header">
        <h4 class="card-title"><?= $repository->getLabel('codes'); ?></h4>
    </div>
    <?php if (count($this->codes) === 0) { ?>
        <div class="card-body"><?= $repository->getMessage('codes.empty'); ?></div>
    <?php } else { ?>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                <tr>
                    <th></th>
                    <th><?= $repository->getLabel('codes.code'); ?></th>
                    <th><?= $repository->getLabel('status'); ?></th>
                    <th><?= $repository->getLabel('codes.member'); ?></th>
                    <th><?= OffersModels::redemptions()->getLabel('claimed_at'); ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($this->codes as $code) { ?>
                    <?php
                    $claim = $code->isClaimed() ? $claims[(int) $code->redemption_id] : null;
                    $hasFree = $hasFree || !$code->isClaimed();
                    ?>
                    <tr>
                        <td>
                            <?php if (!$code->isClaimed()) { ?>
                                <input type="checkbox" class="form-check-input" name="codes[]" value="<?= $code->id; ?>"
                                       aria-label="<?= EncodedHtmlString::encode($code->code); ?>">
                            <?php } ?>
                        </td>
                        <td class="font-monospace"><?= EncodedHtmlString::encode($code->code); ?></td>
                        <td>
                            <span class="badge bg-<?= $code->isClaimed() ? 'secondary' : 'success'; ?>">
                                <?= $repository->getLabel($code->isClaimed() ? 'codes.status.claimed' : 'codes.status.free'); ?>
                            </span>
                        </td>
                        <td>
                            <?= $this->load('/mkt_offers-redemptions/modules/item/claimant', [
                                'claim' => $claim,
                                'claimant' => $claimants[(int) $claim?->id] ?? null,
                            ]); ?>
                        </td>
                        <td><?= DescribeOffer::date($claim?->claimed_at, 'd.m.Y H:i'); ?></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php if ($hasFree) { ?>
            <div class="card-footer">
                <button type="submit" class="btn btn-sm btn-outline-danger">
                    <?= $repository->getLabel('codes.remove'); ?>
                </button>
            </div>
        <?php } ?>
    <?php } ?>
</form>
