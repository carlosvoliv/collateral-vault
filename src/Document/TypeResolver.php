<?php

declare(strict_types=1);

namespace Collateral\Document;

/**
 * Maps the messy, real-world type token carried by a filename onto a canonical
 * {@see DocumentType}. Real archives spell the same kind of document many ways
 * ("RG", "CNH", "doc identidade"); this resolver tames that with an ordered set
 * of substring aliases instead of branching code.
 *
 * Resolution order: exact canonical slug first, then the first alias whose text
 * is contained in the normalized token (so callers can prioritize by ordering).
 */
final readonly class TypeResolver
{
    /** @param array<string, DocumentType> $aliases ordered substring (lowercase) => type */
    public function __construct(
        private array $aliases,
    ) {}

    public function resolve(string $rawType): ?DocumentType
    {
        $normalized = $this->normalize($rawType);

        if ($normalized === '') {
            return null;
        }

        $exact = DocumentType::tryFromSlug(str_replace(' ', '_', $normalized));
        if ($exact !== null) {
            return $exact;
        }

        // Scan aliases against a space-stripped form so "contra cheque" and
        // "contracheque" both hit the same alias.
        $compact = str_replace(' ', '', $normalized);
        foreach ($this->aliases as $needle => $type) {
            if (str_contains($compact, $needle)) {
                return $type;
            }
        }

        return null;
    }

    /** Returns a copy with an extra alias appended (lower priority than existing ones). */
    public function with(string $alias, DocumentType $type): self
    {
        $needle = str_replace(' ', '', $this->normalize($alias));

        return new self([...$this->aliases, $needle => $type]);
    }

    public static function default(): self
    {
        return new self([
            'comprovante' => DocumentType::ComprovanteResidencia,
            'residencia' => DocumentType::ComprovanteResidencia,
            'averb' => DocumentType::Averbacao,
            'antifraude' => DocumentType::Antifraude,
            'holerite' => DocumentType::Holerite,
            'contracheque' => DocumentType::Holerite,
            'ccb' => DocumentType::Ccb,
            'identidade' => DocumentType::Identidade,
            'rg' => DocumentType::Identidade,
            'cnh' => DocumentType::Identidade,
            'doc' => DocumentType::Identidade,
        ]);
    }

    private function normalize(string $raw): string
    {
        $lower = mb_strtolower(trim($raw));

        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', $lower));
    }
}
