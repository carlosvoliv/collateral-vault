<?php

declare(strict_types=1);

namespace Collateral\Source\Backoffice;

use Collateral\Source\SourceDocument;

/**
 * Pulls the collateral documents for a single approved contract from wherever
 * the backoffice keeps them. The returned documents are named by the fund's
 * convention (folder + filename), so they classify the same way as a ZIP upload.
 */
interface DocumentFetcher
{
    /** @return iterable<SourceDocument> */
    public function fetch(string $contract): iterable;
}
