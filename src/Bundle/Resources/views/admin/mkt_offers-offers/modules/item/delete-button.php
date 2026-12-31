<?php

declare(strict_types=1);

use Marktic\Offers\Offers\Models\Offer;
use Marktic\Offers\Partners\Models\Partner;

/** @var Offer|Partner $item */
?>
<form method="post" action="<?= $item->getDeleteURL(); ?>" class="text-end mb-3"
      onsubmit="return confirm('<?= translator()->trans('general.messages.confirm'); ?>');">
    <button type="submit" class="btn btn-danger btn-xs"><?= translator()->trans('delete'); ?></button>
</form>
