<?php

declare(strict_types=1);

namespace Collateral\Intake;

use DateTimeImmutable;

/**
 * Computes where an accepted document is stored: `<prefix>/<date>/<subfolder>/<file>`.
 * Empty segments collapse, so an empty prefix never yields a leading slash or `//`.
 */
final readonly class DestinationPath
{
    public function __construct(
        private string $prefix = '',
    ) {}

    public function for(string $subfolder, string $filename, DateTimeImmutable $date): string
    {
        $parts = array_filter(
            [
                trim($this->prefix, '/'),
                $date->format('Y-m-d'),
                trim($subfolder, '/'),
                $filename,
            ],
            static fn (string $part): bool => $part !== '',
        );

        return implode('/', $parts);
    }
}
