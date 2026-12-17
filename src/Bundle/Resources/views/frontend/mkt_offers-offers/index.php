<?php

/** @var iterable<\Marktic\Offers\Offers\Models\Offer> $items */
$escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<?php if (count($items) === 0): ?>
    <?= $this->load('/partials/empty', ['message' => translator()->trans('mkt_offers-offers.messages.dnx')]); ?>
<?php endif; ?>
<div class="offers-grid row g-3">
    <?php foreach ($items as $item): ?>
        <?php $partner = $item->partner; ?>
        <article class="offer-item col-12 col-md-6 col-lg-4">
            <div class="card h-100">
                <?php if ($item->getCoverUrl()): ?>
                    <img class="card-img-top" src="<?= $escape($item->getCoverUrl()); ?>" alt="<?= $escape($item->name); ?>" loading="lazy" />
                <?php endif; ?>
                <div class="card-body">
                    <?php if ($item->featured): ?>
                        <span class="badge text-bg-warning"><?= $escape(translator()->trans('mkt_offers-offers.labels.featured')); ?></span>
                    <?php endif; ?>
                    <p class="offer-partner">
                        <?php if ($partner?->getLogoUrl()): ?>
                            <img src="<?= $escape($partner->getLogoUrl()); ?>" alt="" loading="lazy" />
                        <?php endif; ?>
                        <?= $escape($partner?->name); ?>
                    </p>
                    <span class="offer-type"><?= $escape($item->getTypeLabel()); ?></span>
                    <h2 class="card-title"><?= $escape($item->name); ?></h2>
                    <?php if ($item->summary || $item->description): ?>
                        <p class="card-text"><?= $escape($item->summary ?: $item->description); ?></p>
                    <?php endif; ?>
                    <?php if ($item->valid_until): ?>
                        <p class="offer-valid-until">
                            <?= $escape(translator()->trans('mkt_offers-offers.labels.valid_until')); ?>:
                            <time datetime="<?= $escape($item->valid_until); ?>"><?= $escape($item->valid_until); ?></time>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</div>
