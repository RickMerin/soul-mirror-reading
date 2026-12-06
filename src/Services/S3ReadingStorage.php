<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\AppConfig;
use Aws\S3\S3Client;

/**
 * Private storage for personalized reading PDFs.
 *
 * Uses S3 when AWS credentials are configured. Otherwise PDFs are kept on the server's own
 * disk under storage/readings/ (blocked from direct web access by an .htaccess deny rule and
 * named by an unguessable UUID); members then download them through the session-gated
 * /api/member-reading-pdf.php, which streams the file.
 */
final class S3ReadingStorage
{
    private ?S3Client $client = null;

    private readonly string $localDir;

    public function __construct(private readonly AppConfig $config, ?string $localDir = null)
    {
        $this->localDir = $localDir ?? dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'readings';
    }

    public function isConfigured(): bool
    {
        return $this->usesS3() || $this->localDirUsable();
    }

    public function usesS3(): bool
    {
        return $this->config->awsAccessKeyId !== ''
            && $this->config->awsSecretAccessKey !== ''
            && $this->config->awsS3Bucket !== ''
            && $this->config->awsRegion !== '';
    }

    /**
     * Absolute path of a locally stored PDF, or null when the key is not stored on local disk.
     */
    public function localPathFor(string $objectKey): ?string
    {
        if ($this->usesS3()) {
            return null;
        }
        $name = basename($objectKey);
        if (preg_match('/^[a-f0-9-]{36}\.pdf$/', $name) !== 1) {
            return null;
        }
        $path = $this->localDir . DIRECTORY_SEPARATOR . $name;

        return is_file($path) ? $path : null;
    }

    private function localDirUsable(): bool
    {
        return is_dir($this->localDir) ? is_writable($this->localDir) : is_writable(dirname($this->localDir));
    }

    private function ensureLocalDir(): void
    {
        if (!is_dir($this->localDir) && !mkdir($this->localDir, 0750, true) && !is_dir($this->localDir)) {
            throw new \RuntimeException('Unable to create local reading storage directory.');
        }
        $htaccess = $this->localDir . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($htaccess)) {
            file_put_contents($htaccess, "Require all denied\nDeny from all\n");
        }
        $index = $this->localDir . DIRECTORY_SEPARATOR . 'index.html';
        if (!is_file($index)) {
            file_put_contents($index, '');
        }
    }

    public function generateObjectKey(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr(ord($bytes[6]) & 0x0f | 0x40);
        $bytes[8] = chr(ord($bytes[8]) & 0x3f | 0x80);
        $hex = bin2hex($bytes);

        return 'readings/' . sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12),
        ) . '.pdf';
    }

    public function uploadPdf(string $localPath, string $objectKey): void
    {
        if (!is_readable($localPath)) {
            throw new \RuntimeException('PDF file is not readable.');
        }

        if (!$this->usesS3()) {
            $this->ensureLocalDir();
            $target = $this->localDir . DIRECTORY_SEPARATOR . basename($objectKey);
            if (!copy($localPath, $target)) {
                throw new \RuntimeException('Unable to store PDF on local disk.');
            }
            @chmod($target, 0640);

            return;
        }

        $this->client()->putObject([
            'Bucket' => $this->config->awsS3Bucket,
            'Key' => $objectKey,
            'SourceFile' => $localPath,
            'ContentType' => 'application/pdf',
            'ACL' => 'private',
        ]);
    }

    public function createPresignedDownloadUrl(string $objectKey, int $ttlSeconds = 900): string
    {
        if (!$this->usesS3()) {
            return MemberUrlBuilder::apiPath('member-reading-pdf.php');
        }

        $cmd = $this->client()->getCommand('GetObject', [
            'Bucket' => $this->config->awsS3Bucket,
            'Key' => $objectKey,
        ]);
        $request = $this->client()->createPresignedRequest($cmd, '+' . (string) $ttlSeconds . ' seconds');

        return (string) $request->getUri();
    }

    public function deleteObject(string $objectKey): void
    {
        if (!$this->usesS3()) {
            $path = $this->localPathFor($objectKey);
            if ($path !== null) {
                @unlink($path);
            }

            return;
        }

        $this->client()->deleteObject([
            'Bucket' => $this->config->awsS3Bucket,
            'Key' => $objectKey,
        ]);
    }

    private function client(): S3Client
    {
        if ($this->client !== null) {
            return $this->client;
        }

        $clientConfig = [
            'version' => 'latest',
            'region' => $this->config->awsRegion,
            'credentials' => [
                'key' => $this->config->awsAccessKeyId,
                'secret' => $this->config->awsSecretAccessKey,
            ],
        ];
        if ($this->config->sslCaBundlePath !== '') {
            $clientConfig['http'] = ['verify' => $this->config->sslCaBundlePath];
        }

        $this->client = new S3Client($clientConfig);

        return $this->client;
    }
}
