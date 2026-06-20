<?php

declare(strict_types=1);

namespace Collateral\Tests\Source\Backoffice;

use Collateral\Source\Backoffice\ApprovedContracts;
use Collateral\Source\Backoffice\BackofficeDocumentSource;
use Collateral\Source\Backoffice\DocumentFetcher;
use Collateral\Source\SourceDocument;
use PHPUnit\Framework\TestCase;

final class BackofficeDocumentSourceTest extends TestCase
{
    public function test_it_fetches_documents_for_each_approved_contract(): void
    {
        $contracts = new class implements ApprovedContracts
        {
            public function all(): iterable
            {
                yield '000123';
                yield '000456';
            }
        };

        $fetcher = new class implements DocumentFetcher
        {
            public function fetch(string $contract): iterable
            {
                yield new SourceDocument($contract, "ccb_{$contract}.pdf", 'pdf-bytes');
                yield new SourceDocument($contract, "holerite_{$contract}.png", 'png-bytes');
            }
        };

        $docs = iterator_to_array((new BackofficeDocumentSource($contracts, $fetcher))->documents(), false);

        self::assertCount(4, $docs);
        self::assertSame(
            ['ccb_000123.pdf', 'holerite_000123.png', 'ccb_000456.pdf', 'holerite_000456.png'],
            array_map(static fn (SourceDocument $d): string => $d->filename, $docs),
        );
        self::assertSame('000123', $docs[0]->folder);
        self::assertSame('000456', $docs[2]->folder);
    }

    public function test_no_approved_contracts_yields_nothing(): void
    {
        $contracts = new class implements ApprovedContracts
        {
            public function all(): iterable
            {
                return [];
            }
        };

        $fetcher = new class implements DocumentFetcher
        {
            public function fetch(string $contract): iterable
            {
                throw new \LogicException('should not be called');
            }
        };

        $docs = iterator_to_array((new BackofficeDocumentSource($contracts, $fetcher))->documents(), false);

        self::assertSame([], $docs);
    }
}
