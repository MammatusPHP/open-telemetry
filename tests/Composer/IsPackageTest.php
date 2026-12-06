<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry\Composer;

use Composer\Package\Link;
use Composer\Package\Package;
use Composer\Semver\Constraint\MatchAllConstraint;
use Mammatus\OpenTelemetry\Composer\IsPackage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use WyriHaximus\AsyncTestUtilities\AsyncTestCase;

final class IsPackageTest extends AsyncTestCase
{
    #[Test]
    #[DataProvider('providePackages')]
    public function matchesOnlyThePackageItself(Package $package, bool $expected): void
    {
        self::assertSame($expected, new IsPackage('react/async')($package));
    }

    /** @return iterable<string, array{Package, bool}> */
    public static function providePackages(): iterable
    {
        yield 'the package itself' => [new Package('react/async', '4.3.0.0', '4.3.0'), true];
        yield 'a similarly named package' => [new Package('react/async-extra', '1.0.0.0', '1.0.0'), false];

        // Regression: selecting packages that require react/async never scanned react/async itself
        $dependent = new Package('mammatus/open-telemetry', '1.0.0.0', '1.0.0');
        $dependent->setRequires([
            'react/async' => new Link('mammatus/open-telemetry', 'react/async', new MatchAllConstraint(), Link::TYPE_REQUIRE),
        ]);

        yield 'a package requiring it' => [$dependent, false];
    }
}
