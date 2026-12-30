<?php

/** @var \Marktic\Offers\Offers\Models\Offer|null $item */
/** @var list<string> $gallery */
$escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<?php if (!$item): ?>
    <p><?= $escape(translator()->trans('mkt_offers-offers.messages.dnx')); ?></p>
<?php else: ?>
    <article class="offer-detail">
        <?php if ($item->getCoverUrl()): ?>
            <img class="offer-cover" src="<?= $escape($item->getCoverUrl()); ?>" alt="<?= $escape($item->name); ?>" />
        <?php endif; ?>
        <p class="offer-partner"><?= $escape($item->partner->name); ?></p>
        <span class="offer-type"><?= $escape($item->getTypeLabel()); ?></span>
        <h1><?= $escape($item->name); ?></h1>
        <?php if ($item->summary): ?>
            <p class="offer-summary"><?= $escape($item->summary); ?></p>
        <?php endif; ?>
        <?php if ($item->description): ?>
            <div class="offer-description"><?= nl2br($escape($item->description)); ?></div>
        <?php endif; ?>
        <?php if ($item->valid_until): ?>
            <p>
                <?= $escape(translator()->trans('mkt_offers-offers.labels.valid_until')); ?>:
                <time datetime="<?= $escape($item->valid_until); ?>"><?= $escape($item->valid_until); ?></time>
            </p>
        <?php endif; ?>
        <?php if ($item->terms): ?>
            <section class="offer-terms">
                <h2><?= $escape(translator()->trans('mkt_offers-offers.labels.terms')); ?></h2>
                <div><?= nl2br($escape($item->terms)); ?></div>
            </section>
        <?php endif; ?>
        <p class="offer-cta-label"><?= $escape($item->getCallToActionLabel()); ?></p>
        <?php if ($item->type === \Marktic\Offers\Offers\Types\OfferType::DiscountLink && $item->url): ?>
            <a href="<?= $escape($item->url); ?>" rel="nofollow noopener" target="_blank">
                <?= $escape($item->getCallToActionLabel()); ?>
            </a>
        <?php endif; ?>
        <?php if ($gallery !== []): ?>
            <div class="offer-gallery">
                <?php foreach ($gallery as $image): ?>
                    <img src="<?= $escape($image); ?>" alt="<?= $escape($item->name); ?>" loading="lazy" />
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>
<?php endif; ?>
