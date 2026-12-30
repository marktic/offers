<?php

declare(strict_types=1);

use Marktic\Offers\Bundle\Admin\Forms\Offers\DetailsForm;
use Marktic\Offers\Utility\OffersModels;

/**
 * Hosts with their own eligibility fields replace this view.
 *
 * @var DetailsForm $form
 */
?>
<div class="card">
    <div class="card-header">
        <h4 class="card-title"><?= OffersModels::offers()->getLabel('audience'); ?></h4>
    </div>
    <div class="card-body">
        <?= $form->getRenderer()->renderRow($form->getElement('eligibility')); ?>
    </div>
</div>
