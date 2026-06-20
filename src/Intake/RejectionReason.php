<?php

declare(strict_types=1);

namespace Collateral\Intake;

use Collateral\Naming\NameRejection;

/**
 * Every way a single document can be turned away by the pipeline, in one
 * vocabulary the operator sees — regardless of which gate refused it.
 */
enum RejectionReason: string
{
    case UnsupportedMediaType = 'unsupported_media_type';
    case NameNotRecognized = 'name_not_recognized';
    case FolderMismatch = 'folder_mismatch';
    case UnknownDocumentType = 'unknown_document_type';
    case StorageFailed = 'storage_failed';

    public static function fromName(NameRejection $rejection): self
    {
        return match ($rejection) {
            NameRejection::NoPatternMatch => self::NameNotRecognized,
            NameRejection::FolderMismatch => self::FolderMismatch,
        };
    }

    public function message(): string
    {
        return match ($this) {
            self::UnsupportedMediaType => 'File type is not accepted.',
            self::NameNotRecognized => 'Filename does not match any known pattern.',
            self::FolderMismatch => 'Filename disagrees with the folder it is stored in.',
            self::UnknownDocumentType => 'Document type could not be recognized.',
            self::StorageFailed => 'File could not be stored (upload could not be verified).',
        };
    }
}
