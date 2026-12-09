<?php

declare(strict_types=1);

namespace Masgeek\ArtisanToolkit\Tests;

use Composer\IO\IOInterface;
use Composer\Script\Event;
use Masgeek\ArtisanToolkit\Composer\Plugin;
use Masgeek\ArtisanToolkit\Support\Artisan;
use Masgeek\ArtisanToolkit\Support\Runner;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ComposerArtisanTest extends TestCase
{
    private string $originalCwd;

    private string $dir;

    protected function setUp(): void
    {
        $this->originalCwd = (string) getcwd();
        $this->dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'artisan-toolkit-'.uniqid();
        mkdir($this->dir);
        chdir($this->dir);
    }

    protected function tearDown(): void
    {
        chdir($this->originalCwd);
        @unlink($this->dir.DIRECTORY_SEPARATOR.'artisan');
        @rmdir($this->dir);
    }

    /**
     * @param  list<string>  $arguments
     */
    private function event(string $name, array $arguments = [], ?IOInterface $io = null): Event
    {
        $event = $this->createStub(Event::class);
        $event->method('getName')->willReturn($name);
        $event->method('getArguments')->willReturn($arguments);
        $event->method('getIO')->willReturn($io ?? $this->createStub(IOInterface::class));

        return $event;
    }

    public function test_every_alias_maps_to_a_command(): void
    {
        foreach (Plugin::ALIASES as $script => $command) {
            $this->assertSame($command, Artisan::commandFor($script));
        }
    }

    public function test_ide_helper_aliases_map_to_the_package_commands(): void
    {
        $this->assertSame('ide-helper:generate', Artisan::commandFor('ide:generate'));
        $this->assertSame('ide-helper:meta', Artisan::commandFor('ide:meta'));
        $this->assertSame('ide-helper:models --write', Artisan::commandFor('ide:models'));
    }

    public function test_an_unmapped_script_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);

        Artisan::commandFor('nope');
    }

    public function test_it_skips_with_a_warning_when_artisan_is_missing(): void
    {
        $io = $this->createMock(IOInterface::class);
        $io->expects($this->once())->method('writeError')->with($this->stringContains('artisan not found'));

        Artisan::run($this->event('ide', [], $io));
    }

    public function test_it_runs_the_mapped_command_with_escaped_arguments(): void
    {
        file_put_contents($this->dir.DIRECTORY_SEPARATOR.'artisan', '<?php echo implode("|", array_slice($argv, 1));');

        $this->expectOutputString('ide:helper|--flag|two words');

        Artisan::run($this->event('ide', ['--flag', 'two words']));
    }

    public function test_a_failing_command_throws(): void
    {
        file_put_contents($this->dir.DIRECTORY_SEPARATOR.'artisan', '<?php exit(3);');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('exit code 3');

        Artisan::run($this->event('cache:reset'));
    }

    public function test_args_are_empty_without_arguments(): void
    {
        $this->assertSame('', Runner::args($this->event('ide')));
    }
}
