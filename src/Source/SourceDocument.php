<?php

declare(strict_types=1);

namespace Collateral\Source;

/**
 * A raw document candidate, regardless of where it came from (an uploaded ZIP
 * or a backoffice fetch). It carries the folder it belongs to (which the naming
 * policy binds against), its base filename and its bytes — nothing here is
 * trusted as classified yet; the engine still runs it through the policy.
 */
final readonly class SourceDocument
{
    public function __construct(
        public ?string $folder,
        public string $filename,
        public string $contents,
    ) {}
}
