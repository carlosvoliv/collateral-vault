<?php

declare(strict_types=1);

namespace Collateral\Intake;

use Collateral\Document\TypeResolver;
use Collateral\Naming\FilenamePolicy;
use Collateral\Source\DocumentSource;
use Collateral\Source\SourceDocument;
use DateTimeImmutable;
use Throwable;

/**
 * The pipeline. Pulls documents from any {@see DocumentSource} and runs each one
 * through the same gates — media type, naming, document type, then store with a
 * post-upload proof — collecting a per-item {@see ItemOutcome} into a
 * reconciled {@see BatchResult}. One bad document never sinks the batch.
 */
final readonly class IntakeEngine
{
    public function __construct(
        private MimeGuard $mime,
        private FilenamePolicy $naming,
        private TypeResolver $types,
        private StoragePort $storage,
        private DestinationPath $paths,
    ) {}

    public function ingest(DocumentSource $source, ?DateTimeImmutable $batchDate = null): BatchResult
    {
        $date = $batchDate ?? new DateTimeImmutable;

        $items = [];
        foreach ($source->documents() as $document) {
            $items[] = $this->handle($document, $date);
        }

        return new BatchResult($items);
    }

    private function handle(SourceDocument $document, DateTimeImmutable $date): ItemOutcome
    {
        if (! $this->mime->isAllowed($document->contents)) {
            return ItemOutcome::rejected($document, RejectionReason::UnsupportedMediaType);
        }

        $parsed = $this->naming->parse($document->filename, $document->folder);
        if (! $parsed->isValid()) {
            return ItemOutcome::rejected($document, RejectionReason::fromName($parsed->rejection));
        }
        $name = $parsed->name;

        $type = $this->types->resolve($name->rawType);
        if ($type === null) {
            return ItemOutcome::rejected($document, RejectionReason::UnknownDocumentType);
        }

        $subfolder = $name->taxId ?? $name->contract ?? $document->folder ?? '';
        $path = $this->paths->for($subfolder, $document->filename, $date);

        if (! $this->store($path, $document->contents)) {
            return ItemOutcome::rejected($document, RejectionReason::StorageFailed);
        }

        return ItemOutcome::accepted($document, $type, $name->contract, $name->taxId, $path);
    }

    /** Stores then proves the write landed and is non-empty; cleans up otherwise. */
    private function store(string $path, string $contents): bool
    {
        try {
            $this->storage->put($path, $contents);
        } catch (Throwable) {
            return false;
        }

        if (! $this->storage->exists($path) || $this->storage->size($path) === 0) {
            if ($this->storage->exists($path)) {
                $this->storage->delete($path);
            }

            return false;
        }

        return true;
    }
}
