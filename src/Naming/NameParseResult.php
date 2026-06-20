<?php

declare(strict_types=1);

namespace Collateral\Naming;

/**
 * The outcome of running a filename through the {@see FilenamePolicy}: either a
 * structured {@see ParsedName}, or a {@see NameRejection} explaining the refusal.
 */
final readonly class NameParseResult
{
    private function __construct(
        public ?ParsedName $name,
        public ?NameRejection $rejection,
    ) {}

    public static function matched(ParsedName $name): self
    {
        return new self($name, null);
    }

    public static function rejected(NameRejection $rejection): self
    {
        return new self(null, $rejection);
    }

    public function isValid(): bool
    {
        return $this->name !== null;
    }
}
