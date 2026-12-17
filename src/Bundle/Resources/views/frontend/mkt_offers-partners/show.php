<?php

/** @var \Marktic\Offers\Partners\Models\Partner|null $item */
/** @var iterable<\Marktic\Offers\Offers\Models\Offer> $offers */
$escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<?php if (!$item): ?>
    <p><?= $escape(translator()->trans('mkt_offers-partners.messages.dnx')); ?></p>
<?php else: ?>
    <section class="partner-detail">
        <?php if ($item->getLogoUrl()): ?>
            <img src="<?= $escape($item->getLogoUrl()); ?>" alt="" />
        <?php endif; ?>
        <h1><?= $escape($item->name); ?></h1>
        <?php if ($item->description): ?>
            <p><?= nl2br($escape($item->description)); ?></p>
        <?php endif; ?>
        <?php if ($item->website): ?>
            <a href="<?= $escape($item->website); ?>" rel="nofollow noopener" target="_blank">
                <?= $escape(translator()->trans('mkt_offers-partners.labels.website')); ?>
            </a>
        <?php endif; ?>
    </section>
    <section class="partner-offers">
        <h2><?= $escape(translator()->trans('mkt_offers-offers.labels.title')); ?></h2>
        <?php foreach ($offers as $offer): ?>
            <article class="offer-item">
                <h3><?= $escape($offer->name); ?></h3>
                <?php if ($offer->summary): ?>
                    <p><?= $escape($offer->summary); ?></p>
                <?php endif; ?>
                <span><?= $escape($offer->getTypeLabel()); ?></span>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
