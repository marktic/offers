<?php

declare(strict_types=1);

use Marktic\Offers\Offers\Models\Offer;
use Marktic\Offers\Utility\OffersModels;

/**
 * Who can claim. Only the host understands its rules, so it can replace this view.
 *
 * @var Offer $item
 */
$rules = json_decode((string) $item->eligibility, true);
?>
<?= OffersModels::offers()->getLabel($rules ? 'audience.restricted' : 'audience.unrestricted'); ?>
