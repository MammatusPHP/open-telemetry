<?php

declare(strict_types=1);

namespace Mammatus\OpenTelemetry\Composer;

use WyriHaximus\Composer\GenerativePluginTooling\Filter\Operators\LogicalOr;
use WyriHaximus\Composer\GenerativePluginTooling\Filter\Package\ComposerJsonRequiresSpecificPackage;
use WyriHaximus\Composer\GenerativePluginTooling\Filter\Package\PackageType;
use WyriHaximus\Composer\GenerativePluginTooling\GenerativePlugin;
use WyriHaximus\Composer\GenerativePluginTooling\Helper\Remove;
use WyriHaximus\Composer\GenerativePluginTooling\Helper\TwigFile;
use WyriHaximus\Composer\GenerativePluginTooling\Item as ItemContract;
use WyriHaximus\Composer\GenerativePluginTooling\LogStages;

use function count;
use function ksort;

final class WithSpanRegisterer implements GenerativePlugin
{
    public static function name(): string
    {
        return Plugin::name();
    }

    public static function log(LogStages $stage): string
    {
        return Plugin::stageLog(
            $stage,
            'Locating #[WithSpan] classes',
            'Found %d #[WithSpan] class(es)',
            'Generated WithSpan registrar in %s second(s)',
        );
    }

    /** @inheritDoc */
    public function filters(): iterable
    {
        yield from LogicalOr::create(
            new ComposerJsonRequiresSpecificPackage('open-telemetry/api', PackageType::PRODUCTION),
            new ComposerJsonRequiresSpecificPackage('open-telemetry/api', PackageType::DEVELOPMENT),
        );
    }

    /** @inheritDoc */
    public function collectors(): iterable
    {
        yield new WithSpanCollector();
    }

    public function compile(string $rootPath, ItemContract ...$items): void
    {
        /** @var array<string, string> $withSpanClasses */
        $withSpanClasses = [];
        foreach ($items as $item) {
            if (! ($item instanceof WithSpanItem)) {
                continue;
            }

            $withSpanClasses[$item->class] = $item->class;
        }

        ksort($withSpanClasses);

        $registrarPath = $rootPath . '/src/WithSpan/Registrar.php';
        Remove::fileOnlyIfItExists($registrarPath);
        if (count($withSpanClasses) === 0) {
            return;
        }

        TwigFile::render(
            $rootPath . '/etc/generated_templates/WithSpanRegistrar.php.twig',
            $registrarPath,
            ['classes' => $withSpanClasses],
        );
    }
}
