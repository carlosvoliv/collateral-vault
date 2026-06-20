<?php

declare(strict_types=1);

namespace Collateral\Tests\Intake;

use Collateral\Document\DocumentType;
use Collateral\Intake\BatchResult;
use Collateral\Intake\BatchStatus;
use Collateral\Intake\ItemOutcome;
use Collateral\Intake\RejectionReason;
use Collateral\Source\SourceDocument;
use PHPUnit\Framework\TestCase;

final class BatchResultTest extends TestCase
{
    public function test_empty_batch(): void
    {
        self::assertSame(BatchStatus::Empty, (new BatchResult([]))->status());
    }

    public function test_all_accepted_is_completed(): void
    {
        $batch = new BatchResult([$this->ok(), $this->ok()]);

        self::assertSame(BatchStatus::Completed, $batch->status());
        self::assertCount(2, $batch->accepted());
        self::assertSame([], $batch->rejected());
    }

    public function test_all_rejected_is_rejected(): void
    {
        $batch = new BatchResult([$this->bad(), $this->bad()]);

        self::assertSame(BatchStatus::Rejected, $batch->status());
    }

    public function test_mixed_is_partial(): void
    {
        $batch = new BatchResult([$this->ok(), $this->bad()]);

        self::assertSame(BatchStatus::CompletedPartial, $batch->status());
        self::assertCount(1, $batch->accepted());
        self::assertCount(1, $batch->rejected());
    }

    private function ok(): ItemOutcome
    {
        return ItemOutcome::accepted(
            new SourceDocument('000123', 'ccb_000123.pdf', 'x'),
            DocumentType::Ccb,
            '000123',
            null,
            '2026-01-02/000123/ccb_000123.pdf',
        );
    }

    private function bad(): ItemOutcome
    {
        return ItemOutcome::rejected(
            new SourceDocument('000123', 'bad.pdf', 'x'),
            RejectionReason::NameNotRecognized,
        );
    }
}
