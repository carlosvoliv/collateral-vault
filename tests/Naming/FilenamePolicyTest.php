<?php

declare(strict_types=1);

namespace Collateral\Tests\Naming;

use Collateral\Naming\FilenamePolicy;
use Collateral\Naming\NameRejection;
use Collateral\Naming\NamingConvention;
use PHPUnit\Framework\TestCase;

final class FilenamePolicyTest extends TestCase
{
    private FilenamePolicy $policy;

    protected function setUp(): void
    {
        $this->policy = new FilenamePolicy(NamingConvention::default());
    }

    public function test_tax_id_folder_pattern(): void
    {
        $result = $this->policy->parse('123.456.789-00_ccb.pdf', folder: '123.456.789-00');

        self::assertTrue($result->isValid());
        self::assertSame('123.456.789-00', $result->name->taxId);
        self::assertNull($result->name->contract);
        self::assertSame('ccb', $result->name->rawType);
        self::assertSame('pdf', $result->name->extension);
    }

    public function test_contract_folder_pattern_with_tax_id(): void
    {
        $result = $this->policy->parse('123.456.789-00_comprovante de residencia_000123.pdf', folder: '000123');

        self::assertTrue($result->isValid());
        self::assertSame('000123', $result->name->contract);
        self::assertSame('123.456.789-00', $result->name->taxId);
        self::assertSame('comprovante de residencia', $result->name->rawType);
    }

    public function test_contract_folder_pattern_without_tax_id(): void
    {
        $result = $this->policy->parse('holerite_000123.PNG', folder: '000123');

        self::assertTrue($result->isValid());
        self::assertSame('000123', $result->name->contract);
        self::assertNull($result->name->taxId);
        self::assertSame('holerite', $result->name->rawType);
        self::assertSame('png', $result->name->extension);
    }

    public function test_folder_mismatch_is_rejected(): void
    {
        $result = $this->policy->parse('ccb_000123.pdf', folder: '999999');

        self::assertFalse($result->isValid());
        self::assertSame(NameRejection::FolderMismatch, $result->rejection);
    }

    public function test_unrecognized_shape_is_rejected(): void
    {
        $result = $this->policy->parse('random-file.pdf', folder: '000123');

        self::assertFalse($result->isValid());
        self::assertSame(NameRejection::NoPatternMatch, $result->rejection);
    }

    public function test_unsupported_extension_is_rejected(): void
    {
        $result = $this->policy->parse('ccb_000123.txt', folder: '000123');

        self::assertFalse($result->isValid());
        self::assertSame(NameRejection::NoPatternMatch, $result->rejection);
    }
}
