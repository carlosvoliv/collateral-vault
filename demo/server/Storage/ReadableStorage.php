<?php

declare(strict_types=1);

namespace Demo\Storage;

/**
 * Retrieval capability for the demo's storage adapters. The library's
 * StoragePort is deliberately write-only (the engine only stores + proves);
 * reading objects back for download is a host concern, so it lives here.
 */
interface ReadableStorage
{
    /** Returns the stored bytes, or null when the object is missing. */
    public function read(string $path): ?string;
}
