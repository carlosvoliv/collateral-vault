<?php

declare(strict_types=1);

namespace Collateral\Source\Zip;

use RuntimeException;

/** Thrown when the uploaded archive cannot be opened or read. */
final class CannotReadArchive extends RuntimeException
{
    public static function open(string $path, int $code): self
    {
        return new self("Could not open archive at \"{$path}\" (ZipArchive code {$code}).");
    }
}
