<?php

declare(strict_types=1);

use Marktic\Offers\Bundle\Admin\Forms\Offers\DetailsForm;
use Marktic\Offers\Offers\Types\OfferType;
use Marktic\Offers\Utility\OffersModels;

/** @var DetailsForm $form */
$form = $this->form;
$renderer = $form->getRenderer();
$repository = OffersModels::offers();
$row = static fn (string $name): string => $renderer->renderRow($form->getElement($name));
$moreFields = $form->moreFields();
?>
<?= $renderer->openTag(); ?>
<?= $renderer->renderHidden(); ?>
<?= $renderer->renderMessages(); ?>
<div class="d-grid gap-4">
    <div class="card">
        <div class="card-header">
            <h4 class="card-title"><?= $repository->getLabel('title.singular'); ?></h4>
        </div>
        <div class="card-body d-grid gap-3">
            <div class="row">
                <div class="col-md-4"><?= $row('partner_id'); ?></div>
                <div class="col-md-8"><?= $row('name'); ?></div>
            </div>
            <?= $row('summary'); ?>
            <?= $row('description'); ?>
            <?= $row('terms'); ?>
            <?= $row('url'); ?>
            <div class="row">
                <div class="col-md-4"><?= $row('valid_from'); ?></div>
                <div class="col-md-4"><?= $row('valid_until'); ?></div>
                <div class="col-md-4"><?= $row('featured'); ?></div>
            </div>
            <div class="row">
                <div class="col-md-4"><?= $row('status'); ?></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h4 class="card-title"><?= $repository->getLabel('panel.code'); ?></h4>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4"><?= $row('type'); ?></div>
                <div class="col-md-8" data-offer-codes="shared"><?= $row('code'); ?></div>
                <p class="col-md-8 mb-0 align-self-end text-muted" data-offer-codes="unique">
                    <?= $repository->getMessage('codes.after_save'); ?>
                </p>
            </div>
        </div>
    </div>

    <?= $this->load('/mkt_offers-offers/modules/form/eligibility', ['form' => $form]); ?>

    <div class="card">
        <div class="card-header">
            <h4 class="card-title"><?= $repository->getLabel('panel.limits'); ?></h4>
        </div>
        <div class="card-body d-grid gap-3">
            <div class="row">
                <div class="col-md-4"><?= $row('redemption_limit_per_user'); ?></div>
                <div class="col-md-4"><?= $row('limit_period'); ?></div>
                <div class="col-md-4"><?= $row('max_claims'); ?></div>
            </div>
            <p class="text-muted mb-0"><?= $repository->getMessage('limits.help'); ?></p>
        </div>
    </div>

    <?php if ($moreFields !== []) { ?>
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><?= $repository->getLabel('panel.more'); ?></h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($moreFields as $name) { ?>
                        <div class="col-md-4"><?= $row($name); ?></div>
                    <?php } ?>
                </div>
            </div>
        </div>
    <?php } ?>

    <?= $renderer->renderButtons(); ?>
</div>
<?= $renderer->closeTag(); ?>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('mkt-offers-offer-form');
        const type = form.querySelector('[name="type"]');
        const limit = form.querySelector('[name="redemption_limit_per_user"]');

        function refresh() {
            const codes = type.value === '<?= OfferType::UniqueCode; ?>' ? 'unique' : 'shared';
            form.querySelectorAll('[data-offer-codes]').forEach(function (block) {
                block.hidden = block.dataset.offerCodes !== codes;
            });
            form.querySelector('[name="limit_period"]').disabled = limit.value === '';
        }

        form.addEventListener('input', refresh);
        form.addEventListener('change', refresh);
        refresh();
    });
</script>
