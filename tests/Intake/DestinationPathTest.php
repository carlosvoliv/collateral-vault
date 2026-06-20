<?php

declare(strict_types=1);

namespace Collateral\Tests\Intake;

use Collateral\Intake\DestinationPath;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class DestinationPathTest extends TestCase
{
    private DateTimeImmutable $date;

    protected function setUp(): void
    {
        $this->date = new DateTimeImmutable('2026-01-02 10:00:00');
    }

    public function test_empty_prefix_does_not_produce_a_leading_slash(): void
    {
        $path = (new DestinationPath)->for('000123', 'ccb_000123.pdf', $this->date);

        self::assertSame('2026-01-02/000123/ccb_000123.pdf', $path);
    }

    public function test_prefix_is_prepended_and_trimmed(): void
    {
        $path = (new DestinationPath('/vault/'))->for('000123', 'ccb_000123.pdf', $this->date);

        self::assertSame('vault/2026-01-02/000123/ccb_000123.pdf', $path);
    }

    public function test_empty_subfolder_collapses(): void
    {
        $path = (new DestinationPath('vault'))->for('', 'notes.pdf', $this->date);

        self::assertSame('vault/2026-01-02/notes.pdf', $path);
    }
}
