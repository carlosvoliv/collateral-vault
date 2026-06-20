<?php

declare(strict_types=1);

namespace Collateral\Naming;

/**
 * The configurable rules for how a fund encodes contract / tax id / type in a
 * filename. This is the "schema" of the intake engine: callers declare their
 * convention as data instead of the engine hard-coding regexes.
 */
final readonly class NamingConvention
{
    /**
     * @param  list<FilenamePattern>  $patterns  ordered; first match wins
     * @param  list<string>  $extensions  accepted file extensions (lowercase, no dot)
     * @param  string  $separator  regex fragment between segments
     * @param  string  $taxIdPattern  regex fragment matching a tax id
     * @param  string  $contractPattern  regex fragment matching a contract id
     */
    public function __construct(
        public array $patterns,
        public string $separator = '[ _-]+',
        public array $extensions = ['pdf', 'png', 'jpg', 'jpeg'],
        public string $taxIdPattern = '\d{3}\.\d{3}\.\d{3}-\d{2}',
        public string $contractPattern = '\d+',
    ) {}

    /**
     * A sensible default covering the three shapes seen in practice:
     *  - `<taxId><sep><type>`              — folder is the tax id
     *  - `<taxId><sep><type><sep><contract>` — folder is the contract
     *  - `<type><sep><contract>`           — folder is the contract, no tax id
     */
    public static function default(): self
    {
        return new self(patterns: [
            new FilenamePattern(
                [Segment::TaxId, Segment::Type, Segment::Contract],
                FolderBinding::Contract,
            ),
            new FilenamePattern(
                [Segment::TaxId, Segment::Type],
                FolderBinding::TaxId,
            ),
            new FilenamePattern(
                [Segment::Type, Segment::Contract],
                FolderBinding::Contract,
            ),
        ]);
    }
}
