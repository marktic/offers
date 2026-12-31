<?php

declare(strict_types=1);

namespace Marktic\Offers\Bundle\Admin\Controllers\Async;

use ByTIC\MediaLibraryModule\Application\Modules\AbstractModule\Controllers\Traits\HasMediaAsyncTrait;
use Marktic\Offers\Bundle\Admin\Controllers\HasOffersTenantTrait;
use Marktic\Offers\Utility\SameOriginRequest;

/**
 * The host's controller must only let signed-in admins in. Every public media
 * action first goes through assertMediaRequestProtected(), which a host can
 * override to use its own CSRF tokens.
 */
trait HasProtectedMediaAsyncTrait
{
    use HasOffersTenantTrait;
    use HasMediaAsyncTrait {
        uploadAttachment as private performUploadAttachment;
        uploadCover as private performUploadCover;
        uploadGallery as private performUploadGallery;
        uploadGalleryImgPicker as private performUploadGalleryImgPicker;
        uploadImage as private performUploadImage;
        uploadLogo as private performUploadLogo;
        cropCover as private performCropCover;
        cropImage as private performCropImage;
        removeCover as private performRemoveCover;
        removeFile as private performRemoveFile;
        removeImage as private performRemoveImage;
        removeLogo as private performRemoveLogo;
        removeMediaItem as private performRemoveMediaItem;
        setDefaultCover as private performSetDefaultCover;
        setDefaultImage as private performSetDefaultImage;
        setDefaultMediaItem as private performSetDefaultMediaItem;
    }

    /** Uploads and changes are only accepted from the host's own pages. */
    protected function assertMediaRequestProtected(): void
    {
        if (!SameOriginRequest::isPost($this->getRequest())) {
            $this->dispatchAccessDeniedResponse();
        }
    }

    public function uploadAttachment()
    {
        $this->assertMediaRequestProtected();

        return $this->performUploadAttachment();
    }

    public function uploadCover()
    {
        $this->assertMediaRequestProtected();

        return $this->performUploadCover();
    }

    public function uploadGallery()
    {
        $this->assertMediaRequestProtected();

        return $this->performUploadGallery();
    }

    public function uploadGalleryImgPicker()
    {
        $this->assertMediaRequestProtected();

        return $this->performUploadGalleryImgPicker();
    }

    public function uploadImage()
    {
        $this->assertMediaRequestProtected();

        return $this->performUploadImage();
    }

    public function uploadLogo()
    {
        $this->assertMediaRequestProtected();

        return $this->performUploadLogo();
    }

    public function cropCover()
    {
        $this->assertMediaRequestProtected();

        return $this->performCropCover();
    }

    public function cropImage()
    {
        $this->assertMediaRequestProtected();

        return $this->performCropImage();
    }

    public function removeCover()
    {
        $this->assertMediaRequestProtected();

        return $this->performRemoveCover();
    }

    public function removeFile()
    {
        $this->assertMediaRequestProtected();

        return $this->performRemoveFile();
    }

    public function removeImage()
    {
        $this->assertMediaRequestProtected();

        return $this->performRemoveImage();
    }

    public function removeLogo()
    {
        $this->assertMediaRequestProtected();

        return $this->performRemoveLogo();
    }

    public function removeMediaItem()
    {
        $this->assertMediaRequestProtected();

        return $this->performRemoveMediaItem();
    }

    public function setDefaultCover()
    {
        $this->assertMediaRequestProtected();

        return $this->performSetDefaultCover();
    }

    public function setDefaultImage()
    {
        $this->assertMediaRequestProtected();

        return $this->performSetDefaultImage();
    }

    public function setDefaultMediaItem()
    {
        $this->assertMediaRequestProtected();

        return $this->performSetDefaultMediaItem();
    }
}
