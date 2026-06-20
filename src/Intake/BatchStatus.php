<?php

declare(strict_types=1);

namespace Collateral\Intake;

/** The reconciled outcome of a whole ingestion batch. */
enum BatchStatus: string
{
    /** No documents were found in the source. */
    case Empty = 'empty';

    /** Every document was accepted. */
    case Completed = 'completed';

    /** Some accepted, some rejected — the batch needs operator attention. */
    case CompletedPartial = 'completed_partial';

    /** Documents were found but none were accepted. */
    case Rejected = 'rejected';
}
