<?php

declare(strict_types=1);

namespace Mammatus\OpenTelemetry\Composer;

use Roave\BetterReflection\Reflection\ReflectionClass;
use WyriHaximus\Composer\GenerativePluginTooling\Item as ItemContract;
use WyriHaximus\Composer\GenerativePluginTooling\ItemCollector;

use function dirname;
use function file_exists;

final class Collector implements ItemCollector
{
    /** @return iterable<ItemContract> */
    public function collect(ReflectionClass $class): iterable
    {
        $fileName = $class->getFileName();
        if ($fileName === null) {
            return;
        }

        $functionsFile = dirname($fileName) . '/functions.php';
        /** @phpstan-ignore wyrihaximus.reactphp.blocking.function.fileExists */
        if (! file_exists($functionsFile)) {
            return;
        }

        yield new Item(ProjectRoot::relativePath($functionsFile));
    }
}
