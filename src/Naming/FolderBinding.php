<?php

declare(strict_types=1);

namespace Collateral\Naming;

/**
 * Which parsed segment, if any, must equal the name of the folder the file
 * lives in. Archives are organized by fund/contract, so a file is only valid
 * when it sits in the folder its own name claims.
 */
enum FolderBinding
{
    /** No folder constraint. */
    case None;

    /** The parent folder must equal the parsed contract. */
    case Contract;

    /** The parent folder must equal the parsed tax id. */
    case TaxId;
}
