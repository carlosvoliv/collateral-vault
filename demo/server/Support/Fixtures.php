<?php

declare(strict_types=1);

namespace Demo\Support;

use Collateral\Source\Backoffice\ApprovedContracts;
use Collateral\Source\Backoffice\BackofficeDocumentSource;
use Collateral\Source\Backoffice\DocumentFetcher;
use Collateral\Source\DocumentSource;
use Collateral\Source\SourceDocument;
use ZipArchive;

/**
 * Generated, fully synthetic sample data — no real client, CPF, or document.
 * The CPFs are valid-format placeholders; the bytes are minimal magic-number
 * headers so the MIME guard behaves like it would on real scans/PDFs.
 */
final class Fixtures
{
    /** A minimal but real PDF header (libmagic reports application/pdf). */
    public static function pdf(): string
    {
        return "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n1 0 obj<< /Type /Catalog >>endobj\ntrailer<< /Root 1 0 R >>\n%%EOF";
    }

    /** A minimal PNG (signature + IHDR) — libmagic reports image/png. */
    public static function png(): string
    {
        return "\x89PNG\r\n\x1A\n\x00\x00\x00\x0DIHDR\x00\x00\x00\x01\x00\x00\x00\x01\x08\x06\x00\x00\x00";
    }

    /**
     * A sample ZIP exercising every outcome: clean documents, a tax-id folder,
     * plus one of each rejection (unknown type, folder mismatch, bad name,
     * unsupported media) and archive noise to be skipped.
     */
    public static function sampleZip(): string
    {
        $pdf = self::pdf();
        $png = self::png();

        $entries = [
            // Contract 000123 — fully clean.
            '000123/ccb_000123.pdf' => $pdf,
            '000123/holerite_000123.png' => $png,
            '000123/comprovante de residencia_000123.pdf' => $pdf,
            // Contract 000456 — clean + a few problems.
            '000456/ccb_000456.pdf' => $pdf,
            '000456/antifraude_000456.pdf' => $pdf,
            '000456/boleto_000456.pdf' => $pdf,            // unknown document type
            '000456/averbacao_000456.pdf' => 'not a real pdf, just text', // unsupported media
            // Tax-id folder (drives a tax-id subfolder on storage).
            '111.444.777-35/111.444.777-35_ccb.pdf' => $pdf,
            // Folder mismatch: file claims 000123 but sits under 000789.
            '000789/ccb_000123.pdf' => $pdf,
            // Unrecognized name.
            '000123/scan-final-v2.pdf' => $pdf,
            // Archive noise — must be skipped.
            '000123/.DS_Store' => 'noise',
            '__MACOSX/000123/._ccb_000123.pdf' => 'mac noise',
        ];

        $tmp = tempnam(sys_get_temp_dir(), 'cvsample').'.zip';
        $zip = new ZipArchive;
        $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($entries as $name => $contents) {
            $zip->addFromString($name, $contents);
        }
        $zip->close();

        $bytes = (string) file_get_contents($tmp);
        @unlink($tmp);

        return $bytes;
    }

    /**
     * The automated path: contracts the "backoffice" already approved, with
     * their documents fetched on demand. 000888 carries one unknown type to
     * show the backoffice flows through the very same gates.
     */
    public static function backofficeSource(): DocumentSource
    {
        $contracts = new class implements ApprovedContracts
        {
            public function all(): iterable
            {
                yield '000777';
                yield '000888';
            }
        };

        $fetcher = new class implements DocumentFetcher
        {
            public function fetch(string $contract): iterable
            {
                yield new SourceDocument($contract, "ccb_{$contract}.pdf", Fixtures::pdf());
                yield new SourceDocument($contract, "holerite_{$contract}.png", Fixtures::png());

                if ($contract === '000888') {
                    yield new SourceDocument($contract, "boleto_{$contract}.pdf", Fixtures::pdf());
                }
            }
        };

        return new BackofficeDocumentSource($contracts, $fetcher);
    }
}
