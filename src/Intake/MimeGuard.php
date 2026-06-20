<?php

declare(strict_types=1);

namespace Collateral\Intake;

/**
 * Decides whether a document's real media type is one the vault accepts.
 * Collateral is scans/photos/PDFs, so anything else (zip-in-zip, office docs,
 * empty files) is refused up front — by content, not by filename.
 */
final class MimeGuard
{
    /** @var list<string> */
    private array $allowed;

    /** @param list<string> $allowed accepted media types */
    public function __construct(
        private readonly MimeDetector $detector,
        array $allowed = ['application/pdf', 'image/png', 'image/jpeg'],
    ) {
        $this->allowed = array_values($allowed);
    }

    public function detect(string $bytes): ?string
    {
        return $this->detector->detect($bytes);
    }

    public function isAllowed(string $bytes): bool
    {
        $mime = $this->detector->detect($bytes);

        return $mime !== null && in_array($mime, $this->allowed, true);
    }
}
