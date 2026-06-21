<?php

declare(strict_types=1);

namespace Demo\Storage;

use Aws\S3\S3Client;
use Collateral\Intake\StoragePort;
use Throwable;

/**
 * Real object-storage {@see StoragePort} over the S3 API — pointed at MinIO for
 * the demo. This is the "host wires the port to real infra" story: the engine
 * never knows it is talking to S3.
 */
final class S3Storage implements ReadableStorage, StoragePort
{
    public function __construct(
        private readonly S3Client $client,
        private readonly string $bucket,
    ) {}

    public function read(string $path): ?string
    {
        try {
            return (string) $this->client->getObject(['Bucket' => $this->bucket, 'Key' => $path])['Body'];
        } catch (Throwable) {
            return null;
        }
    }

    public function put(string $path, string $contents): void
    {
        $this->client->putObject([
            'Bucket' => $this->bucket,
            'Key' => $path,
            'Body' => $contents,
        ]);
    }

    public function exists(string $path): bool
    {
        return $this->client->doesObjectExist($this->bucket, $path);
    }

    public function size(string $path): int
    {
        try {
            $head = $this->client->headObject(['Bucket' => $this->bucket, 'Key' => $path]);

            return (int) ($head['ContentLength'] ?? 0);
        } catch (Throwable) {
            return 0;
        }
    }

    public function delete(string $path): void
    {
        $this->client->deleteObject(['Bucket' => $this->bucket, 'Key' => $path]);
    }
}
