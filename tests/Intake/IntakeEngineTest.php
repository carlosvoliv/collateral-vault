<?php

declare(strict_types=1);

namespace Collateral\Tests\Intake;

use Collateral\Document\DocumentType;
use Collateral\Document\TypeResolver;
use Collateral\Intake\BatchStatus;
use Collateral\Intake\DestinationPath;
use Collateral\Intake\InMemoryStorage;
use Collateral\Intake\IntakeEngine;
use Collateral\Intake\MimeDetector;
use Collateral\Intake\MimeGuard;
use Collateral\Intake\RejectionReason;
use Collateral\Intake\StoragePort;
use Collateral\Naming\FilenamePolicy;
use Collateral\Naming\NamingConvention;
use Collateral\Source\DocumentSource;
use Collateral\Source\SourceDocument;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class IntakeEngineTest extends TestCase
{
    private const PDF = '%PDF-1.4 fake';

    private DateTimeImmutable $date;

    protected function setUp(): void
    {
        $this->date = new DateTimeImmutable('2026-01-02 09:00:00');
    }

    public function test_it_accepts_classifies_and_stores_a_valid_document(): void
    {
        $storage = new InMemoryStorage;
        $batch = $this->engine($storage)->ingest(
            $this->source(new SourceDocument('000123', 'ccb_000123.pdf', self::PDF)),
            $this->date,
        );

        self::assertSame(BatchStatus::Completed, $batch->status());

        $item = $batch->items[0];
        self::assertTrue($item->accepted);
        self::assertSame(DocumentType::Ccb, $item->type);
        self::assertSame('000123', $item->contract);
        self::assertSame('2026-01-02/000123/ccb_000123.pdf', $item->storedPath);
        self::assertSame([self::PDF], array_values($storage->all()));
    }

    public function test_tax_id_folder_drives_the_subfolder(): void
    {
        $storage = new InMemoryStorage;
        $batch = $this->engine($storage)->ingest(
            $this->source(new SourceDocument('123.456.789-00', '123.456.789-00_ccb.pdf', self::PDF)),
            $this->date,
        );

        self::assertSame('2026-01-02/123.456.789-00/123.456.789-00_ccb.pdf', $batch->items[0]->storedPath);
        self::assertSame('123.456.789-00', $batch->items[0]->taxId);
    }

    public function test_prefix_is_applied_to_stored_path(): void
    {
        $batch = $this->engine(new InMemoryStorage, prefix: 'vault')->ingest(
            $this->source(new SourceDocument('000123', 'ccb_000123.pdf', self::PDF)),
            $this->date,
        );

        self::assertSame('vault/2026-01-02/000123/ccb_000123.pdf', $batch->items[0]->storedPath);
    }

    public function test_unsupported_media_type_is_rejected_and_not_stored(): void
    {
        $storage = new InMemoryStorage;
        $batch = $this->engine($storage)->ingest(
            $this->source(new SourceDocument('000123', 'ccb_000123.pdf', 'just text')),
            $this->date,
        );

        self::assertFalse($batch->items[0]->accepted);
        self::assertSame(RejectionReason::UnsupportedMediaType, $batch->items[0]->reason);
        self::assertSame([], $storage->all());
    }

    public function test_unrecognized_name_is_rejected(): void
    {
        $batch = $this->engine(new InMemoryStorage)->ingest(
            $this->source(new SourceDocument('000123', 'random.pdf', self::PDF)),
            $this->date,
        );

        self::assertSame(RejectionReason::NameNotRecognized, $batch->items[0]->reason);
    }

    public function test_folder_mismatch_is_rejected(): void
    {
        $batch = $this->engine(new InMemoryStorage)->ingest(
            $this->source(new SourceDocument('999999', 'ccb_000123.pdf', self::PDF)),
            $this->date,
        );

        self::assertSame(RejectionReason::FolderMismatch, $batch->items[0]->reason);
    }

    public function test_unknown_document_type_is_rejected(): void
    {
        $batch = $this->engine(new InMemoryStorage)->ingest(
            $this->source(new SourceDocument('000123', 'boleto_000123.pdf', self::PDF)),
            $this->date,
        );

        self::assertSame(RejectionReason::UnknownDocumentType, $batch->items[0]->reason);
    }

    public function test_storage_failure_is_rejected(): void
    {
        $throwing = new class implements StoragePort
        {
            public function put(string $path, string $contents): void
            {
                throw new RuntimeException('boom');
            }

            public function exists(string $path): bool
            {
                return false;
            }

            public function size(string $path): int
            {
                return 0;
            }

            public function delete(string $path): void {}
        };

        $batch = $this->engine($throwing)->ingest(
            $this->source(new SourceDocument('000123', 'ccb_000123.pdf', self::PDF)),
            $this->date,
        );

        self::assertSame(RejectionReason::StorageFailed, $batch->items[0]->reason);
    }

    public function test_zero_byte_upload_is_deleted_and_rejected(): void
    {
        $zeroByte = new class implements StoragePort
        {
            public array $deleted = [];

            public function put(string $path, string $contents): void {}

            public function exists(string $path): bool
            {
                return true;
            }

            public function size(string $path): int
            {
                return 0;
            }

            public function delete(string $path): void
            {
                $this->deleted[] = $path;
            }
        };

        $batch = $this->engine($zeroByte)->ingest(
            $this->source(new SourceDocument('000123', 'ccb_000123.pdf', self::PDF)),
            $this->date,
        );

        self::assertSame(RejectionReason::StorageFailed, $batch->items[0]->reason);
        self::assertSame(['2026-01-02/000123/ccb_000123.pdf'], $zeroByte->deleted);
    }

    public function test_one_bad_document_does_not_sink_the_batch(): void
    {
        $batch = $this->engine(new InMemoryStorage)->ingest(
            $this->source(
                new SourceDocument('000123', 'ccb_000123.pdf', self::PDF),
                new SourceDocument('000123', 'boleto_000123.pdf', self::PDF),
            ),
            $this->date,
        );

        self::assertSame(BatchStatus::CompletedPartial, $batch->status());
        self::assertCount(1, $batch->accepted());
        self::assertCount(1, $batch->rejected());
    }

    private function engine(StoragePort $storage, string $prefix = ''): IntakeEngine
    {
        return new IntakeEngine(
            new MimeGuard($this->fakeDetector()),
            new FilenamePolicy(NamingConvention::default()),
            TypeResolver::default(),
            $storage,
            new DestinationPath($prefix),
        );
    }

    private function fakeDetector(): MimeDetector
    {
        return new class implements MimeDetector
        {
            public function detect(string $bytes): ?string
            {
                if ($bytes === '') {
                    return null;
                }

                return str_starts_with($bytes, '%PDF') ? 'application/pdf' : 'text/plain';
            }
        };
    }

    private function source(SourceDocument ...$documents): DocumentSource
    {
        return new class($documents) implements DocumentSource
        {
            /** @param list<SourceDocument> $documents */
            public function __construct(private readonly array $documents) {}

            public function documents(): iterable
            {
                yield from $this->documents;
            }
        };
    }
}
