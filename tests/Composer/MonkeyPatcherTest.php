<?php

declare(strict_types=1);

namespace Mammatus\Tests\OpenTelemetry\Composer;

use Mammatus\OpenTelemetry\Composer\Item;
use Mammatus\OpenTelemetry\Composer\MonkeyPatcher;
use Mammatus\OpenTelemetry\Composer\WithSpanItem;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\Attributes\Test;
use stdClass;
use WyriHaximus\AsyncTestUtilities\AsyncTestCase;

use function file_get_contents;
use function file_put_contents;
use function mkdir;
use function substr_count;

final class MonkeyPatcherTest extends AsyncTestCase
{
    use UsesGenerativePluginProjectRoot;

    private const string FUNCTIONS_FILE = 'vendor/react/async/src/functions.php';

    #[Test]
    #[DoesNotPerformAssertions]
    public function compileSkipsWhenNoItems(): void
    {
        new MonkeyPatcher()->compile($this->projectRoot);
    }

    #[Test]
    public function compileSkipsAlreadyPatched(): void
    {
        $patched = '<?php namespace React\Async; function async_original(callable $function): callable { return $function; }';
        $this->writeFunctionsFile($patched);

        new MonkeyPatcher()->compile($this->projectRoot, new Item(self::FUNCTIONS_FILE));

        self::assertSame($patched, file_get_contents($this->projectRoot . self::FUNCTIONS_FILE));
    }

    #[Test]
    public function compilePatchesReactAsyncFunctionsFileOnce(): void
    {
        $this->writeFunctionsFile('<?php namespace React\Async; function async(callable $function): callable { return $function; }');

        // Every react/async class yields an item for the same functions file
        new MonkeyPatcher()->compile(
            $this->projectRoot,
            new WithSpanItem(stdClass::class),
            new Item('vendor/react/async/src/missing.php'),
            new Item(self::FUNCTIONS_FILE),
            new Item(self::FUNCTIONS_FILE),
        );

        $contents = file_get_contents($this->projectRoot . self::FUNCTIONS_FILE);
        self::assertIsString($contents);
        self::assertSame(1, substr_count($contents, 'function async_original(callable $function): callable'));
        self::assertSame(1, substr_count($contents, '\\Mammatus\\OpenTelemetry\\async($function)'));
    }

    private function writeFunctionsFile(string $contents): void
    {
        mkdir($this->projectRoot . 'vendor/react/async/src', recursive: true);
        file_put_contents($this->projectRoot . self::FUNCTIONS_FILE, $contents);
    }
}
