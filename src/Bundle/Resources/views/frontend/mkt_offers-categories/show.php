<?php

/** @var \Marktic\Offers\Categories\Models\Category|null $item */
/** @var iterable<\Marktic\Offers\Offers\Models\Offer> $offers */
$escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<?php if (!$item): ?>
    <p><?= $escape(translator()->trans('mkt_offers-categories.messages.dnx')); ?></p>
<?php else: ?>
    <h1><?= $escape($item->name); ?></h1>
    <?php if ($item->description): ?>
        <p><?= nl2br($escape($item->description)); ?></p>
    <?php endif; ?>
    <div class="category-offers">
        <?php foreach ($offers as $offer): ?>
            <article class="offer-item">
                <?php if ($offer->getCoverUrl()): ?>
                    <img src="<?= $escape($offer->getCoverUrl()); ?>" alt="<?= $escape($offer->name); ?>" loading="lazy" />
                <?php endif; ?>
                <h2><?= $escape($offer->name); ?></h2>
                <?php if ($offer->summary): ?>
                    <p><?= $escape($offer->summary); ?></p>
                <?php endif; ?>
                <span><?= $escape($offer->getTypeLabel()); ?></span>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
