<?php

/** @var iterable<\Marktic\Offers\Categories\Models\Category> $items */
$escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<nav class="offer-categories" aria-label="<?= $escape(translator()->trans('mkt_offers-categories.labels.title')); ?>">
    <ul>
        <?php foreach ($items as $item): ?>
            <li>
                <span><?= $escape($item->name); ?></span>
                <?php if ($item->description): ?>
                    <p><?= $escape($item->description); ?></p>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>
