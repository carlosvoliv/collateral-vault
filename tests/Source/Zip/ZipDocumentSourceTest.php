<?php

declare(strict_types=1);

namespace Collateral\Tests\Source\Zip;

use Collateral\Source\DocumentSource;
use Collateral\Source\Zip\ZipDocumentSource;
use PHPUnit\Framework\TestCase;
use ZipArchive;

final class ZipDocumentSourceTest extends TestCase
{
    public function test_it_is_a_document_source_over_a_zip_path(): void
    {
        $zipPath = tempnam(sys_get_temp_dir(), 'cv_').'.zip';
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('000123/ccb_000123.pdf', 'pdf-bytes');
        $zip->close();

        $source = new ZipDocumentSource($zipPath);
        self::assertInstanceOf(DocumentSource::class, $source);

        $docs = iterator_to_array($source->documents(), false);
        @unlink($zipPath);

        self::assertCount(1, $docs);
        self::assertSame('ccb_000123.pdf', $docs[0]->filename);
        self::assertSame('000123', $docs[0]->folder);
    }
}
