<?php

declare(strict_types=1);

namespace Collateral\Intake;

use Generator;
use ZipArchive;

/**
 * Walks an uploaded ZIP and yields one {@see ArchiveEntry} per real document,
 * lazily. Directory entries, dotfiles (`.DS_Store`, `._foo`) and the
 * `__MACOSX` sidecar tree are skipped — they are archive noise, never collateral.
 */
final class ArchiveWalker
{
    /** @return Generator<ArchiveEntry> */
    public function walk(string $zipPath): Generator
    {
        $zip = new ZipArchive;
        $code = $zip->open($zipPath);

        if ($code !== true) {
            throw CannotReadArchive::open($zipPath, (int) $code);
        }

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);

                if ($name === false || str_ends_with($name, '/') || $this->shouldSkip($name)) {
                    continue;
                }

                $contents = $zip->getFromIndex($i);

                yield new ArchiveEntry(
                    folder: $this->folderOf($name),
                    filename: basename($name),
                    contents: $contents === false ? '' : $contents,
                );
            }
        } finally {
            $zip->close();
        }
    }

    private function shouldSkip(string $name): bool
    {
        if (str_starts_with(basename($name), '.')) {
            return true;
        }

        return in_array('__MACOSX', explode('/', $name), true);
    }

    private function folderOf(string $name): ?string
    {
        $dir = dirname($name);

        return $dir === '.' || $dir === '' ? null : basename($dir);
    }
}
