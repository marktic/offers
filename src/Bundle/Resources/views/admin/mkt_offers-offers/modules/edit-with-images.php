<?php

declare(strict_types=1);

/**
 * Edit page of offers and partners: the form, with the image panels next to it.
 *
 * @var string $controller mkt_offers-offers or mkt_offers-partners
 */
$form = '/' . $controller . '/modules/item-form';
?>
<form method="post" action="<?= $this->item->getDeleteURL(); ?>" class="text-end mb-3"
      onsubmit="return confirm('<?= translator()->trans('general.messages.confirm'); ?>');">
    <button type="submit" class="btn btn-danger btn-xs"><?= translator()->trans('delete'); ?></button>
</form>

<?= $this->Flash()->render($this->controller); ?>

<div class="row g-4">
    <div class="col-xl-8">
        <?= $this->load($this->existPath($form) ? $form : '/abstract/modules/item-form'); ?>
    </div>
    <div class="col-xl-4">
        <?= $this->load('/mkt_offers-offers/modules/item/image-panels', ['controller' => $controller]); ?>
    </div>
</div>
