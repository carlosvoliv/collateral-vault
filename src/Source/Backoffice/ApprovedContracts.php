<?php

declare(strict_types=1);

namespace Collateral\Source\Backoffice;

/**
 * Supplies the contracts the backoffice has already approved ("ok") and whose
 * collateral should be pulled automatically. Implemented by the host against
 * its own database — the library only depends on the contract identifiers.
 */
interface ApprovedContracts
{
    /** @return iterable<string> contract identifiers */
    public function all(): iterable;
}
