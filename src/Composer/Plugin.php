<?php

declare(strict_types=1);

namespace Mammatus\OpenTelemetry\Composer;

use WyriHaximus\Composer\GenerativePluginTooling\LogStages;

final class Plugin
{
    public static function name(): string
    {
        return 'mammatus/open-telemetry';
    }

    public static function stageLog(LogStages $stage, string $init, string $collected, string $completion): string
    {
        return match ($stage) {
            LogStages::Init => $init,
            LogStages::Error => 'An error occurred: %s',
            LogStages::Collected => $collected,
            LogStages::Completion => $completion,
        };
    }
}
