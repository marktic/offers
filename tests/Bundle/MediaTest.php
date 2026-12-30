<?php

declare(strict_types=1);

namespace Marktic\Offers\Tests\Bundle;

use ByTIC\MediaLibrary\Exceptions\FileCannotBeAdded\FileUnacceptableForCollection;
use ByTIC\MediaLibrary\FileAdder\FileAdderFactory;
use ByTIC\MediaLibrary\Support\MediaModels;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Marktic\Offers\Tests\Support\DatabaseTestCase;
use Marktic\Offers\Utility\OffersModels;
use Nip\Container\Container;
use Nip\Filesystem\FileDisk;
use Nip\Filesystem\FilesystemManager;
use Nip\Records\Record;
use Nip\Records\RecordManager;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/** Uploads real files the way the admin gallery does. MediaLibrary needs MySQL. */
final class MediaTest extends DatabaseTestCase
{
    private string $root;

    protected function setUp(): void
    {
        if (!getenv('OFFERS_TEST_MYSQL_SOCKET')) {
            self::markTestSkipped('Set OFFERS_TEST_MYSQL_SOCKET to run the media tests.');
        }
        if (!extension_loaded('gd')) {
            self::markTestSkipped('The media tests draw their images with GD.');
        }
        parent::setUp();
        MediaModels::records()->setDB(Container::getInstance()->get('db.connection'));
        MediaModels::properties()->setDB(Container::getInstance()->get('db.connection'));

        $this->root = sys_get_temp_dir() . '/' . uniqid('offers-media-');
        mkdir($this->root);
        $filesystem = new FilesystemManager();
        $filesystem->set('public', new FileDisk(new LocalFilesystemAdapter($this->root), []));
        Container::getInstance()->set('filesystem', $filesystem);
    }

    protected function tearDown(): void
    {
        if (isset($this->root)) {
            (new LocalFilesystemAdapter(dirname($this->root)))->deleteDirectory(basename($this->root));
        }
        parent::tearDown();
    }

    public function testCoverIsStoredWithACroppedThumbnail(): void
    {
        $offer = $this->createOffer();
        $this->upload($offer, 'covers', 1200, 1200);

        $stored = $this->reload(OffersModels::offers(), (int) $offer->id);

        self::assertTrue($stored->hasCover());
        self::assertSame([640, 360], $this->imageSize($stored->getCover()->getPath('thumb')));
        self::assertSame([1200, 1200], $this->imageSize($stored->getCover()->getPath()));
    }

    public function testSmallLogoIsAcceptedAndKeepsItsShape(): void
    {
        $id = $this->createPartner();
        $this->upload(OffersModels::partners()->findOne($id), 'logos', 180, 60);
        $this->upload(OffersModels::partners()->findOne($this->createPartner()), 'logos', 1000, 500);

        $partner = $this->reload(OffersModels::partners(), $id);

        self::assertTrue($partner->hasLogo());
        self::assertSame([180, 60], $this->imageSize($partner->getLogo()->getPath('thumb')));
        $wide = $this->reload(OffersModels::partners(), $id + 1);
        self::assertSame([400, 200], $this->imageSize($wide->getLogo()->getPath('thumb')));
    }

    public function testTooSmallCoverIsRefused(): void
    {
        $this->expectException(FileUnacceptableForCollection::class);
        $this->upload($this->createOffer(), 'covers', 300, 200);
    }

    private function upload(Record $record, string $collection, int $width, int $height): void
    {
        $path = $this->root . '/' . uniqid('source-') . '.png';
        imagepng(imagecreatetruecolor($width, $height), $path);

        FileAdderFactory::create($record, new UploadedFile($path, 'picture.png', 'image/png', null, true))
            ->toMediaCollection($collection);
    }

    /** The record as the next request loads it. */
    private function reload(RecordManager $repository, int $id): Record
    {
        $repository->getRegistry()->clear();

        return $repository->findOne($id);
    }

    /** @return array{int, int} */
    private function imageSize(string $path): array
    {
        return array_slice(getimagesize($this->root . '/' . ltrim($path, '/')), 0, 2);
    }
}
