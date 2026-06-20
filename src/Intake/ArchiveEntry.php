<?php

declare(strict_types=1);

namespace Collateral\Intake;

/**
 * A single document found inside an archive: the folder it lived in (its
 * immediate parent, which the naming policy binds against), its base filename,
 * and its raw bytes.
 */
final readonly class ArchiveEntry
{
    public function __construct(
        public ?string $folder,
        public string $filename,
        public string $contents,
    ) {}
}
