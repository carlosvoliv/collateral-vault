<?php

declare(strict_types=1);

namespace Collateral\Source;

/**
 * Where collateral documents come from. The engine consumes a source without
 * caring whether the bytes arrived as an operator's ZIP upload or were fetched
 * automatically for backoffice-approved contracts — both feed the same
 * classify/validate/store pipeline.
 *
 * @see Zip\ZipDocumentSource
 * @see Backoffice\BackofficeDocumentSource
 */
interface DocumentSource
{
    /** @return iterable<SourceDocument> streamed lazily */
    public function documents(): iterable;
}
