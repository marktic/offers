<?php

declare(strict_types=1);

use Marktic\Offers\Utility\OffersModels;

$repository = OffersModels::offers();
?>
<thead>
<tr>
    <th><?= $repository->getLabel('title.singular'); ?></th>
    <th><?= $repository->getLabel('type'); ?></th>
    <th><?= $repository->getLabel('audience'); ?></th>
    <th><?= $repository->getLabel('redemption_limit_per_user'); ?></th>
    <th><?= $repository->getLabel('valid_until'); ?></th>
    <th class="text-end"><?= $repository->getLabel('claimed_count'); ?></th>
    <th><?= $repository->getLabel('status'); ?></th>
</tr>
</thead>
