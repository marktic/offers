<?php

declare(strict_types=1);

use Marktic\Offers\Redemptions\Models\Redemption;
use Nip\Records\Record;
use Nip\Utility\EncodedHtmlString;

/**
 * @var Redemption|null $claim
 * @var Record|null $claimant
 */
if (!$claim) {
    return;
}
?>
<?php if ($claimant) { ?>
    <a href="<?= $claimant->getURL(); ?>"><?= EncodedHtmlString::encode($claimant->getName()); ?></a>
<?php } else { ?>
    <?= EncodedHtmlString::encode($claim->subject_type . ' #' . $claim->subject_id); ?>
<?php } ?>
