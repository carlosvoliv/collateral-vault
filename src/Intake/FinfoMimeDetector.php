<?php

declare(strict_types=1);

namespace Collateral\Intake;

use finfo;

/**
 * {@see MimeDetector} backed by PHP's fileinfo (libmagic). This is the
 * production detector: it inspects the leading bytes, so a `.pdf` that is
 * really an image — or an empty file — is reported truthfully.
 */
final class FinfoMimeDetector implements MimeDetector
{
    public function detect(string $bytes): ?string
    {
        if ($bytes === '') {
            return null;
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);

        return $mime === false || $mime === '' ? null : $mime;
    }
}
