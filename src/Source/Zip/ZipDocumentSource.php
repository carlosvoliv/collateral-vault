<?php

declare(strict_types=1);

namespace Collateral\Source\Zip;

use Collateral\Source\DocumentSource;

/**
 * The operator-upload path: a {@see DocumentSource} backed by a ZIP on disk.
 * Documents arrive named by the fund's convention, so they still flow through
 * the naming policy downstream like any other source.
 */
final readonly class ZipDocumentSource implements DocumentSource
{
    public function __construct(
        private string $zipPath,
        private ArchiveWalker $walker = new ArchiveWalker,
    ) {}

    public function documents(): iterable
    {
        return $this->walker->walk($this->zipPath);
    }
}
