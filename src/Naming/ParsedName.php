<?php

declare(strict_types=1);

namespace Collateral\Naming;

use Collateral\Document\TypeResolver;

/**
 * The structured pieces pulled out of a collateral filename once it matched a
 * pattern. `rawType` is the unresolved type token — feed it to a
 * {@see TypeResolver} to get a canonical document type.
 */
final readonly class ParsedName
{
    public function __construct(
        public ?string $contract,
        public ?string $taxId,
        public string $rawType,
        public string $extension,
    ) {}
}
