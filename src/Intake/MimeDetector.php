<?php

declare(strict_types=1);

namespace Collateral\Intake;

/**
 * Detects the real media type of a blob from its bytes (magic number), never
 * from its extension. Abstracted so the engine can be tested without libmagic
 * and so hosts can swap the detection backend.
 */
interface MimeDetector
{
    /** Returns the detected media type, or null when it cannot be determined. */
    public function detect(string $bytes): ?string;
}
