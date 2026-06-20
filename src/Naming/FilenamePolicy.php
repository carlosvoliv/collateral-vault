<?php

declare(strict_types=1);

namespace Collateral\Naming;

/**
 * Compiles a {@see NamingConvention} into regexes and runs filenames against
 * it. This is the deterministic heart of intake: given a filename and the
 * folder it lives in, decide whether it is well-formed and, if so, extract its
 * structured parts.
 *
 * Patterns are tried in order; the first whose regex matches wins, after which
 * the folder binding is enforced (a binding mismatch is a rejection, not a
 * fallthrough to the next pattern).
 */
final class FilenamePolicy
{
    public function __construct(
        private readonly NamingConvention $convention,
    ) {}

    public function parse(string $filename, ?string $folder = null): NameParseResult
    {
        foreach ($this->convention->patterns as $pattern) {
            if (preg_match($this->regexFor($pattern), $filename, $m) !== 1) {
                continue;
            }

            $contract = $m['contract'] ?? null;
            $taxId = $m['taxId'] ?? null;

            if (! $this->folderMatches($pattern->binding, $folder, $contract, $taxId)) {
                return NameParseResult::rejected(NameRejection::FolderMismatch);
            }

            return NameParseResult::matched(new ParsedName(
                contract: $contract,
                taxId: $taxId,
                rawType: $m['type'] ?? '',
                extension: strtolower($m['ext']),
            ));
        }

        return NameParseResult::rejected(NameRejection::NoPatternMatch);
    }

    private function regexFor(FilenamePattern $pattern): string
    {
        $body = implode(
            $this->convention->separator,
            array_map(fn (Segment $s): string => $this->group($s), $pattern->segments),
        );

        $ext = implode('|', array_map(
            static fn (string $e): string => preg_quote($e, '/'),
            $this->convention->extensions,
        ));

        return '/^'.$body.'\.(?P<ext>'.$ext.')$/i';
    }

    private function group(Segment $segment): string
    {
        return match ($segment) {
            Segment::Contract => '(?P<contract>'.$this->convention->contractPattern.')',
            Segment::TaxId => '(?P<taxId>'.$this->convention->taxIdPattern.')',
            Segment::Type => '(?P<type>.+?)',
        };
    }

    private function folderMatches(
        FolderBinding $binding,
        ?string $folder,
        ?string $contract,
        ?string $taxId,
    ): bool {
        return match ($binding) {
            FolderBinding::None => true,
            FolderBinding::Contract => $folder !== null && $folder === $contract,
            FolderBinding::TaxId => $folder !== null && $folder === $taxId,
        };
    }
}
