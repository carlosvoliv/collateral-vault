<?php

declare(strict_types=1);

namespace Collateral\Tests\Document;

use Collateral\Document\DocumentType;
use PHPUnit\Framework\TestCase;

final class DocumentTypeTest extends TestCase
{
    public function test_try_from_slug_is_case_and_whitespace_insensitive(): void
    {
        self::assertSame(DocumentType::Ccb, DocumentType::tryFromSlug('  CCB '));
        self::assertNull(DocumentType::tryFromSlug('unknown'));
    }

    public function test_slugs_lists_every_case_value(): void
    {
        self::assertSame(
            ['ccb', 'averbacao', 'identidade', 'antifraude', 'comprovante_residencia', 'holerite'],
            DocumentType::slugs(),
        );
    }

    public function test_every_case_has_a_label(): void
    {
        foreach (DocumentType::cases() as $type) {
            self::assertNotSame('', $type->label());
        }
    }
}
