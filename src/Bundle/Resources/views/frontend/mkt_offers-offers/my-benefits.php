<?php

/** @var iterable<\Marktic\Offers\Redemptions\Models\Redemption> $items */
$escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<section class="my-benefits">
    <h1><?= $escape(translator()->trans('mkt_offers-redemptions.labels.title')); ?></h1>
    <?php foreach ($items as $item): ?>
        <article class="redemption-item">
            <h2><?= $escape(translator()->trans('mkt_offers-offers.labels.title.singular')); ?> #<?= $escape($item->offer_id); ?></h2>
            <p><?= $escape(translator()->trans('mkt_offers-redemptions.labels.status.' . $item->status)); ?></p>
            <time datetime="<?= $escape($item->claimed_at); ?>"><?= $escape($item->claimed_at); ?></time>
            <?php if ($item->code): ?>
                <p class="redemption-code"><?= $escape($item->code); ?></p>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
