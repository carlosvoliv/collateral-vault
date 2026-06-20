<?php

declare(strict_types=1);

namespace Collateral\Tests\Intake;

use Collateral\Intake\ArchiveEntry;
use Collateral\Intake\ArchiveWalker;
use Collateral\Intake\CannotReadArchive;
use PHPUnit\Framework\TestCase;
use ZipArchive;

final class ArchiveWalkerTest extends TestCase
{
    private string $zipPath;

    protected function setUp(): void
    {
        $this->zipPath = tempnam(sys_get_temp_dir(), 'cv_').'.zip';

        $zip = new ZipArchive;
        $zip->open($this->zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addEmptyDir('000123');
        $zip->addFromString('000123/ccb_000123.pdf', 'pdf-bytes');
        $zip->addFromString('000123/holerite_000123.png', 'png-bytes');
        $zip->addFromString('000123/.DS_Store', 'noise');
        $zip->addFromString('__MACOSX/000123/._ccb_000123.pdf', 'mac-noise');
        $zip->addFromString('notes.txt', 'root-level');
        $zip->close();
    }

    protected function tearDown(): void
    {
        @unlink($this->zipPath);
    }

    public function test_it_yields_only_real_documents_with_folder_and_contents(): void
    {
        /** @var list<ArchiveEntry> $entries */
        $entries = iterator_to_array((new ArchiveWalker)->walk($this->zipPath), false);

        $byName = [];
        foreach ($entries as $entry) {
            $byName[$entry->filename] = $entry;
        }

        self::assertSame(
            ['ccb_000123.pdf', 'holerite_000123.png', 'notes.txt'],
            array_keys($byName),
        );

        self::assertSame('000123', $byName['ccb_000123.pdf']->folder);
        self::assertSame('pdf-bytes', $byName['ccb_000123.pdf']->contents);
        self::assertNull($byName['notes.txt']->folder);
    }

    public function test_it_skips_dotfiles_and_macosx_and_directories(): void
    {
        $names = array_map(
            static fn (ArchiveEntry $e): string => $e->filename,
            iterator_to_array((new ArchiveWalker)->walk($this->zipPath), false),
        );

        self::assertNotContains('.DS_Store', $names);
        self::assertNotContains('._ccb_000123.pdf', $names);
        self::assertCount(3, $names);
    }

    public function test_it_throws_on_an_unreadable_archive(): void
    {
        $this->expectException(CannotReadArchive::class);

        iterator_to_array((new ArchiveWalker)->walk('/no/such/archive.zip'), false);
    }
}
