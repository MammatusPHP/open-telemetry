<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry\Composer;

use Mammatus\OpenTelemetry\Composer\ProjectRoot;
use PHPUnit\Framework\Attributes\Test;
use WyriHaximus\AsyncTestUtilities\AsyncTestCase;

use function dirname;
use function mkdir;
use function str_replace;

use const DIRECTORY_SEPARATOR;

final class ProjectRootTest extends AsyncTestCase
{
    #[Test]
    public function relativePathFromProjectFile(): void
    {
        $absolutePath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'Composer' . DIRECTORY_SEPARATOR . 'ProjectRoot.php';

        self::assertSame(
            'src/Composer/ProjectRoot.php',
            ProjectRoot::relativePath($absolutePath),
        );
    }

    #[Test]
    public function absolutePathRoundTrip(): void
    {
        $projectRoot = dirname(__DIR__, 2);
        $relative    = 'src/Composer/ProjectRoot.php';

        self::assertSame(
            $projectRoot . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'Composer' . DIRECTORY_SEPARATOR . 'ProjectRoot.php',
            ProjectRoot::absolutePath($projectRoot, $relative),
        );
    }

    #[Test]
    public function relativePathFromBackslashedProjectFile(): void
    {
        $absolutePath = str_replace('/', '\\', dirname(__DIR__, 2) . '/src/Composer/ProjectRoot.php');

        self::assertSame(
            'src/Composer/ProjectRoot.php',
            ProjectRoot::relativePath($absolutePath),
        );
    }

    #[Test]
    public function absolutePathFallsBackToFilesystemRootWithoutComposerInstalledJson(): void
    {
        // A vendor/composer directory without installed.json is not a project root
        mkdir($this->getTmpDir() . 'vendor/composer', recursive: true);

        // The filesystem root is / on Unix and a drive like C:\ on Windows
        $root = $this->getTmpDir();
        while (dirname($root) !== $root) {
            $root = dirname($root);
        }

        self::assertSame(
            $root . 'foo' . DIRECTORY_SEPARATOR . 'bar',
            ProjectRoot::absolutePath($this->getTmpDir(), 'foo/bar'),
        );
    }
}
