<?php

declare(strict_types=1);

use ByTIC\MediaLibraryModule\MediaModule;
use Marktic\Offers\Partners\Models\Partner;

/** @var Partner $item */
MediaModule::initAssets();
?>
<?= MediaModule::loadView('/admin/panels/images-gallery', [
    'item' => $item,
    'uploadUrl' => $item->compileURL('AsyncUploadGallery'),
]); ?>
