<?php

declare(strict_types=1);

namespace Collateral\Intake;

/**
 * Where accepted documents land (object storage, a bucket, a disk). The engine
 * verifies every write after the fact — `put` then `exists`/`size` — so a silent
 * or zero-byte upload is caught and rejected instead of trusted.
 */
interface StoragePort
{
    /** Stores the bytes at the given path. Implementations throw on failure. */
    public function put(string $path, string $contents): void;

    public function exists(string $path): bool;

    /** Size in bytes of the stored object, or 0 if it is missing. */
    public function size(string $path): int;

    public function delete(string $path): void;
}
