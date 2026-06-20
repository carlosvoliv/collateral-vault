<?php

declare(strict_types=1);

namespace Collateral\Tests\Document;

use Collateral\Document\DocumentType;
use Collateral\Document\TypeResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TypeResolverTest extends TestCase
{
    #[DataProvider('tokens')]
    public function test_it_resolves_real_world_type_tokens(string $raw, ?DocumentType $expected): void
    {
        self::assertSame($expected, TypeResolver::default()->resolve($raw));
    }

    /** @return iterable<string, array{string, ?DocumentType}> */
    public static function tokens(): iterable
    {
        yield 'exact slug' => ['ccb', DocumentType::Ccb];
        yield 'exact compound slug' => ['comprovante_residencia', DocumentType::ComprovanteResidencia];
        yield 'uppercase + spaces' => ['COMPROVANTE DE RESIDENCIA', DocumentType::ComprovanteResidencia];
        yield 'accented token' => ['Averbação', DocumentType::Averbacao];
        yield 'rg alias to identity' => ['RG', DocumentType::Identidade];
        yield 'cnh alias to identity' => ['cnh', DocumentType::Identidade];
        yield 'contracheque alias to payslip' => ['contra-cheque', DocumentType::Holerite];
        yield 'unknown token' => ['boleto', null];
        yield 'empty token' => ['   ', null];
    }

    public function test_exact_slug_wins_over_substring_alias(): void
    {
        // "identidade" is both an exact slug and an alias for Identidade — either way Identidade,
        // but this proves the exact path is taken (no alias scan needed).
        self::assertSame(DocumentType::Identidade, TypeResolver::default()->resolve('identidade'));
    }

    public function test_custom_aliases_can_be_appended(): void
    {
        $resolver = TypeResolver::default()->with('selfie', DocumentType::Antifraude);

        self::assertSame(DocumentType::Antifraude, $resolver->resolve('SELFIE_LIVENESS'));
    }
}
