<?php

declare(strict_types=1);

use Marktic\Offers\Utility\OffersModels;

$repository = OffersModels::partners();
?>
<thead>
<tr>
    <th><?= $repository->getLabel('title.singular'); ?></th>
    <th><?= $repository->getLabel('website'); ?></th>
    <th><?= $repository->getLabel('status'); ?></th>
</tr>
</thead>
