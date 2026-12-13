<?php

/** @var iterable<\Marktic\Offers\Partners\Models\Partner> $items */
$escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<div class="partners-grid row g-3">
    <?php foreach ($items as $item): ?>
        <article class="partner-item col-12 col-md-6 col-lg-4">
            <div class="card h-100">
                <?php if ($item->getLogoUrl()): ?>
                    <img class="card-img-top" src="<?= $escape($item->getLogoUrl()); ?>" alt="" loading="lazy" />
                <?php endif; ?>
                <div class="card-body">
                    <h2 class="card-title"><?= $escape($item->name); ?></h2>
                    <?php if ($item->description): ?>
                        <p class="card-text"><?= $escape($item->description); ?></p>
                    <?php endif; ?>
                    <?php if ($item->website): ?>
                        <a href="<?= $escape($item->website); ?>" rel="nofollow noopener" target="_blank">
                            <?= $escape(translator()->trans('mkt_offers-partners.labels.website')); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</div>
