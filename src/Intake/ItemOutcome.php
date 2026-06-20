<?php

declare(strict_types=1);

namespace Collateral\Intake;

use Collateral\Document\DocumentType;
use Collateral\Source\SourceDocument;

/**
 * What the pipeline decided about one document: either accepted (classified and
 * stored, with its path) or rejected (with a typed {@see RejectionReason}). The
 * source folder/filename are kept either way so the operator can trace it back.
 */
final readonly class ItemOutcome
{
    private function __construct(
        public string $filename,
        public ?string $folder,
        public bool $accepted,
        public ?DocumentType $type,
        public ?string $contract,
        public ?string $taxId,
        public ?string $storedPath,
        public ?RejectionReason $reason,
    ) {}

    public static function accepted(
        SourceDocument $document,
        DocumentType $type,
        ?string $contract,
        ?string $taxId,
        string $storedPath,
    ): self {
        return new self(
            filename: $document->filename,
            folder: $document->folder,
            accepted: true,
            type: $type,
            contract: $contract,
            taxId: $taxId,
            storedPath: $storedPath,
            reason: null,
        );
    }

    public static function rejected(SourceDocument $document, RejectionReason $reason): self
    {
        return new self(
            filename: $document->filename,
            folder: $document->folder,
            accepted: false,
            type: null,
            contract: null,
            taxId: null,
            storedPath: null,
            reason: $reason,
        );
    }
}
