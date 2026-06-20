<?php

declare(strict_types=1);

namespace Collateral\Source\Backoffice;

use Collateral\Source\DocumentSource;

/**
 * The automated path: instead of an operator uploading a ZIP, the backoffice
 * names the approved contracts and the documents are fetched for each one. The
 * yielded documents feed the very same pipeline as an upload — no operator step.
 */
final readonly class BackofficeDocumentSource implements DocumentSource
{
    public function __construct(
        private ApprovedContracts $contracts,
        private DocumentFetcher $fetcher,
    ) {}

    public function documents(): iterable
    {
        foreach ($this->contracts->all() as $contract) {
            yield from $this->fetcher->fetch($contract);
        }
    }
}
