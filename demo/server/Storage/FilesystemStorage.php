<?php

declare(strict_types=1);

namespace Demo\Storage;

use Collateral\Intake\StoragePort;

/**
 * Portable fallback {@see StoragePort} — writes objects under a local directory
 * so the demo runs anywhere, no Docker needed. Used when MinIO is unreachable.
 */
final class FilesystemStorage implements ReadableStorage, StoragePort
{
    public function __construct(private readonly string $root)
    {
        if (! is_dir($this->root)) {
            mkdir($this->root, 0777, true);
        }
    }

    public function read(string $path): ?string
    {
        return is_file($this->abs($path)) ? (string) file_get_contents($this->abs($path)) : null;
    }

    public function put(string $path, string $contents): void
    {
        $abs = $this->abs($path);
        @mkdir(dirname($abs), 0777, true);

        if (file_put_contents($abs, $contents) === false) {
            throw new \RuntimeException("Could not write {$path}.");
        }
    }

    public function exists(string $path): bool
    {
        return is_file($this->abs($path));
    }

    public function size(string $path): int
    {
        return is_file($this->abs($path)) ? (int) filesize($this->abs($path)) : 0;
    }

    public function delete(string $path): void
    {
        @unlink($this->abs($path));
    }

    private function abs(string $path): string
    {
        return rtrim($this->root, '/').'/'.ltrim($path, '/');
    }
}
