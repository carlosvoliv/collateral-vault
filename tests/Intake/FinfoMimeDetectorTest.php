<?php

declare(strict_types=1);

namespace Collateral\Tests\Intake;

use Collateral\Intake\FinfoMimeDetector;
use PHPUnit\Framework\TestCase;

final class FinfoMimeDetectorTest extends TestCase
{
    private FinfoMimeDetector $detector;

    protected function setUp(): void
    {
        if (! class_exists(\finfo::class)) {
            self::markTestSkipped('ext-fileinfo is not available.');
        }

        $this->detector = new FinfoMimeDetector;
    }

    public function test_it_detects_a_pdf_by_magic_number(): void
    {
        self::assertSame('application/pdf', $this->detector->detect("%PDF-1.4\n%\xE2\xE3\xCF\xD3\n"));
    }

    public function test_it_detects_a_png_by_magic_number(): void
    {
        $png = "\x89PNG\r\n\x1A\n\x00\x00\x00\x0DIHDR\x00\x00\x00\x01\x00\x00\x00\x01\x08\x06\x00\x00\x00";

        self::assertSame('image/png', $this->detector->detect($png));
    }

    public function test_it_detects_a_jpeg_by_magic_number(): void
    {
        $jpeg = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00\xFF\xD9";

        self::assertSame('image/jpeg', $this->detector->detect($jpeg));
    }

    public function test_plain_text_is_not_mistaken_for_a_document(): void
    {
        self::assertSame('text/plain', $this->detector->detect('just some notes'));
    }

    public function test_empty_content_is_undetectable(): void
    {
        self::assertNull($this->detector->detect(''));
    }
}
