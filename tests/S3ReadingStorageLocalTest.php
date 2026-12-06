<?php

declare(strict_types=1);

namespace App\Tests;

use App\Services\S3ReadingStorage;
use PHPUnit\Framework\TestCase;

final class S3ReadingStorageLocalTest extends TestCase
{
    public function testStoresAndFindsPdfOnLocalDiskWhenAwsIsNotConfigured(): void
    {
        $dir = sys_get_temp_dir() . '/smr-readings-' . bin2hex(random_bytes(4));
        $storage = new S3ReadingStorage(TestAppConfig::make(), $dir);

        self::assertFalse($storage->usesS3());
        self::assertTrue($storage->isConfigured());

        $src = tempnam(sys_get_temp_dir(), 'pdf');
        file_put_contents($src, '%PDF-1.4 test');
        $key = $storage->generateObjectKey();
        $storage->uploadPdf($src, $key);

        $path = $storage->localPathFor($key);
        self::assertNotNull($path);
        self::assertSame('%PDF-1.4 test', file_get_contents($path));
        self::assertFileExists($dir . '/.htaccess');
        self::assertStringContainsString('member-reading-pdf.php', $storage->createPresignedDownloadUrl($key));
        self::assertNull($storage->localPathFor('readings/../../etc/passwd'));

        $storage->deleteObject($key);
        self::assertNull($storage->localPathFor($key));
    }
}
