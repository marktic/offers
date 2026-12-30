<?php

use Marktic\Offers\Utility\OffersModels;

/** @var list<\Marktic\Offers\Redemptions\Models\Redemption> $items */
$escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<div class="table-responsive">
    <?php if ($items === []): ?>
        <p><?= $escape(translator()->trans('mkt_offers-redemptions.messages.dnx')); ?></p>
    <?php endif; ?>
    <table class="table">
        <thead>
        <tr>
            <th><?= $escape(OffersModels::redemptions()->getLabel('offer_id')); ?></th>
            <th><?= $escape(translator()->trans('mkt_offers-redemptions.labels.subject_id')); ?></th>
            <th><?= $escape(translator()->trans('mkt_offers-redemptions.labels.status')); ?></th>
            <th><?= $escape(translator()->trans('mkt_offers-redemptions.labels.claimed_at')); ?></th>
            <th><?= $escape(translator()->trans('mkt_offers-redemptions.labels.redeemed_at')); ?></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?= $escape($item->offer_id); ?></td>
                <td><?= $escape($item->subject_type . ':' . $item->subject_id); ?></td>
                <td><?= $escape(translator()->trans('mkt_offers-redemptions.labels.status.' . $item->status)); ?></td>
                <td><?= $escape($item->claimed_at); ?></td>
                <td><?= $escape($item->redeemed_at); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
