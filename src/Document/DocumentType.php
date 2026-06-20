<?php

declare(strict_types=1);

namespace Collateral\Document;

/**
 * The collateral document kinds expected for each contract backing a
 * securitization operation. Slugs are what filenames carry; labels are for
 * display.
 */
enum DocumentType: string
{
    case Ccb = 'ccb';
    case Averbacao = 'averbacao';
    case Identidade = 'identidade';
    case Antifraude = 'antifraude';
    case ComprovanteResidencia = 'comprovante_residencia';
    case Holerite = 'holerite';

    public function label(): string
    {
        return match ($this) {
            self::Ccb => 'CCB',
            self::Averbacao => 'Averbação',
            self::Identidade => 'Documento de identidade',
            self::Antifraude => 'Antifraude',
            self::ComprovanteResidencia => 'Comprovante de residência',
            self::Holerite => 'Holerite',
        };
    }

    public static function tryFromSlug(string $slug): ?self
    {
        return self::tryFrom(strtolower(trim($slug)));
    }

    /** @return list<string> */
    public static function slugs(): array
    {
        return array_map(static fn (self $t): string => $t->value, self::cases());
    }
}
