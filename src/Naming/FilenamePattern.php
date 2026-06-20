<?php

declare(strict_types=1);

namespace Collateral\Naming;

/**
 * One shape a valid filename may take: an ordered list of {@see Segment}s plus
 * an optional {@see FolderBinding} tying a segment to the parent folder.
 *
 * Patterns are pure data — the {@see FilenamePolicy} compiles them into regexes
 * using the surrounding {@see NamingConvention} (separator, extensions, tokens).
 */
final readonly class FilenamePattern
{
    /** @param list<Segment> $segments */
    public function __construct(
        public array $segments,
        public FolderBinding $binding = FolderBinding::None,
    ) {}
}
