<?php

declare(strict_types=1);

namespace Mammatus\OpenTelemetry\Composer;

use Composer\Package\PackageInterface;
use WyriHaximus\Composer\GenerativePluginTooling\PackageFilter;

final readonly class IsPackage implements PackageFilter
{
    public function __construct(private string $name)
    {
    }

    public function __invoke(PackageInterface $package): bool
    {
        return $package->getName() === $this->name;
    }
}
