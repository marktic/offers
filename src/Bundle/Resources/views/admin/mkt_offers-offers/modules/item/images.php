<?php

declare(strict_types=1);

use ByTIC\MediaLibraryModule\MediaModule;
use Marktic\Offers\Offers\Models\Offer;

/** @var Offer $item */
MediaModule::initAssets();
?>
<?= MediaModule::loadView('/admin/panels/images-gallery', [
    'item' => $item,
    'uploadUrl' => $item->compileURL('AsyncUploadGallery'),
]); ?>

<?= MediaModule::loadView('/admin/panels/covers-gallery', [
    'item' => $item,
    'uploadUrl' => $item->compileURL('AsyncUploadGallery'),
]); ?>
