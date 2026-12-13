<?php

/** @var array<int, array{name: string, description: ?string, type: string}> $items */
?>
<?php if (count($items) === 0): ?>
    <?= $this->load('/partials/empty', ['message' => translator()->trans('mkt_offers-offers.messages.dnx')]); ?>
<?php endif; ?>
<div class="offers-list">
    <?php foreach ($items as $item): ?>
        <article class="offer-item">
            <h2><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?></h2>
            <?php if ($item['description'] !== null && $item['description'] !== ''): ?>
                <p><?= htmlspecialchars($item['description'], ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>
