<?php

declare(strict_types=1);

namespace Collateral\Naming;

/**
 * Why a filename was refused by the naming policy. These are the deterministic
 * rejection reasons the intake engine surfaces to the operator.
 */
enum NameRejection: string
{
    /** No configured pattern matched the filename. */
    case NoPatternMatch = 'no_pattern_match';

    /** The file claimed a contract/tax id that disagrees with its folder. */
    case FolderMismatch = 'folder_mismatch';

    public function message(): string
    {
        return match ($this) {
            self::NoPatternMatch => 'Filename does not match any known pattern.',
            self::FolderMismatch => 'Filename disagrees with the folder it is stored in.',
        };
    }
}
