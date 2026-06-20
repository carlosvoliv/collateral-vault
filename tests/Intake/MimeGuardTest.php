<?php

declare(strict_types=1);

namespace Collateral\Tests\Intake;

use Collateral\Intake\MimeDetector;
use Collateral\Intake\MimeGuard;
use PHPUnit\Framework\TestCase;

final class MimeGuardTest extends TestCase
{
    public function test_it_allows_configured_types_and_refuses_others(): void
    {
        $guard = new MimeGuard($this->detectorReturning('application/pdf'));
        self::assertTrue($guard->isAllowed('whatever'));

        $guard = new MimeGuard($this->detectorReturning('application/zip'));
        self::assertFalse($guard->isAllowed('whatever'));
    }

    public function test_undetectable_content_is_refused(): void
    {
        $guard = new MimeGuard($this->detectorReturning(null));

        self::assertNull($guard->detect('whatever'));
        self::assertFalse($guard->isAllowed('whatever'));
    }

    public function test_allowed_list_is_configurable(): void
    {
        $guard = new MimeGuard($this->detectorReturning('image/tiff'), ['image/tiff']);

        self::assertTrue($guard->isAllowed('whatever'));
    }

    private function detectorReturning(?string $mime): MimeDetector
    {
        return new class($mime) implements MimeDetector
        {
            public function __construct(private readonly ?string $mime) {}

            public function detect(string $bytes): ?string
            {
                return $this->mime;
            }
        };
    }
}
