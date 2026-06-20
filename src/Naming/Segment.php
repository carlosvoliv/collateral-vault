<?php

declare(strict_types=1);

namespace Collateral\Naming;

use Collateral\Document\TypeResolver;

/**
 * A variable part a collateral filename can encode. A {@see FilenamePattern}
 * is an ordered list of these, separated by the convention's separator.
 */
enum Segment
{
    /** The contract / operation identifier the document backs. */
    case Contract;

    /** The borrower tax identifier (CPF/CNPJ-shaped by default). */
    case TaxId;

    /** The raw document-type token, later mapped by a {@see TypeResolver}. */
    case Type;
}
