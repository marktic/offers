<?php

/** @var array<int, array{name: string, slug: string, summary: string, type: string, type_label: string, featured: bool, cover_url: ?string, valid_until: ?string, partner_name: string, partner_logo_url: ?string}> $items */
?>
<?php if (count($items) === 0): ?>
    <?= $this->load('/partials/empty', ['message' => translator()->trans('mkt_offers-offers.messages.dnx')]); ?>
<?php endif; ?>
<div class="offers-grid row g-3">
    <?php foreach ($items as $item): ?>
        <article class="offer-item col-12 col-md-6 col-lg-4">
            <div class="card h-100">
                <?php if ($item['cover_url']): ?>
                    <img class="card-img-top" src="<?= htmlspecialchars($item['cover_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" />
                <?php endif; ?>
                <div class="card-body">
                    <?php if ($item['featured']): ?>
                        <span class="badge text-bg-warning"><?= htmlspecialchars(translator()->trans('mkt_offers-offers.labels.featured'), ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endif; ?>
                    <p class="offer-partner">
                        <?php if ($item['partner_logo_url']): ?>
                            <img src="<?= htmlspecialchars($item['partner_logo_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="" loading="lazy" />
                        <?php endif; ?>
                        <?= htmlspecialchars($item['partner_name'], ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                    <span class="offer-type"><?= htmlspecialchars($item['type_label'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <h2 class="card-title"><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?></h2>
                    <?php if ($item['summary'] !== ''): ?>
                        <p class="card-text"><?= htmlspecialchars($item['summary'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endif; ?>
                    <?php if ($item['valid_until']): ?>
                        <p class="offer-valid-until">
                            <?= htmlspecialchars(translator()->trans('mkt_offers-offers.labels.valid_until'), ENT_QUOTES, 'UTF-8'); ?>:
                            <time datetime="<?= htmlspecialchars($item['valid_until'], ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($item['valid_until'], ENT_QUOTES, 'UTF-8'); ?></time>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</div>
