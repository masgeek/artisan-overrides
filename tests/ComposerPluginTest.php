<?php

declare(strict_types=1);

namespace Masgeek\ArtisanToolkit\Tests;

use Composer\Composer;
use Composer\IO\IOInterface;
use Composer\Package\RootPackageInterface;
use Masgeek\ArtisanToolkit\Composer\Plugin;
use Masgeek\ArtisanToolkit\Support\Artisan;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

final class ComposerPluginTest extends TestCase
{
    /**
     * @param  array<string, list<string>>  $scripts
     * @param  array<string, mixed>  $extra
     * @return array<string, list<string>>|null Scripts the plugin wrote, null if it wrote none.
     */
    private function activate(array $scripts = [], array $extra = []): ?array
    {
        $written = null;

        $package = $this->createStub(RootPackageInterface::class);
        $package->method('getScripts')->willReturn($scripts);
        $package->method('getExtra')->willReturn($extra);
        $package->method('setScripts')->willReturnCallback(function (array $s) use (&$written): void {
            $written = $s;
        });

        $composer = $this->createStub(Composer::class);
        $composer->method('getPackage')->willReturn($package);

        (new Plugin)->activate($composer, $this->createStub(IOInterface::class));

        return $written;
    }

    public function test_it_registers_aliases_for_artisan_commands(): void
    {
        $scripts = $this->activate();

        $callback = [Artisan::class.'::run'];

        $this->assertSame($callback, $scripts['ide']);
        $this->assertSame($callback, $scripts['model:gen']);
        $this->assertSame($callback, $scripts['artisan']);
        $this->assertSame(array_keys(Plugin::ALIASES), array_keys($scripts));
    }

    public function test_existing_scripts_are_never_overwritten(): void
    {
        $scripts = $this->activate(['ide' => ['echo mine']]);

        $this->assertSame(['echo mine'], $scripts['ide']);
        $this->assertArrayHasKey('model:gen', $scripts);
    }

    public function test_it_writes_nothing_when_every_alias_already_exists(): void
    {
        $all = array_map(fn () => ['x'], Plugin::ALIASES);

        $this->assertNull($this->activate($all));
    }

    public function test_it_can_be_disabled_from_the_root_package(): void
    {
        $this->assertNull($this->activate([], ['artisan-toolkit' => ['aliases' => false]]));
    }

    public function test_deactivate_and_uninstall_are_no_ops(): void
    {
        $plugin = new Plugin;
        $composer = $this->createStub(Composer::class);
        $io = $this->createStub(IOInterface::class);

        $plugin->deactivate($composer, $io);
        $plugin->uninstall($composer, $io);

        $this->addToAssertionCount(1);
    }

    public function test_a_consumer_project_loads_the_plugin_and_forwards_alias_arguments(): void
    {
        $composer = (new ExecutableFinder)->find('composer');

        if ($composer === null) {
            $this->markTestSkipped('Composer CLI is not available.');
        }

        $root = dirname(__DIR__);
        $dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'artisan-toolkit-consumer-'.uniqid();
        mkdir($dir);

        try {
            file_put_contents($dir.DIRECTORY_SEPARATOR.'composer.json', json_encode([
                'repositories' => [[
                    'type' => 'path',
                    'url' => str_replace('\\', '/', $root),
                    'options' => ['symlink' => true],
                ]],
                'require' => ['masgeek/artisan-toolkit' => '@dev'],
                'config' => ['allow-plugins' => ['masgeek/artisan-toolkit' => true]],
                'minimum-stability' => 'dev',
                'prefer-stable' => true,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            // A stub artisan exposes the argv the alias forwarded, without needing a Laravel app.
            file_put_contents(
                $dir.DIRECTORY_SEPARATOR.'artisan',
                '<?php echo implode("|", array_slice($argv, 1));',
            );

            $install = new Process([$composer, 'install', '--no-interaction', '--no-progress'], $dir);
            $install->setTimeout(300);
            $install->mustRun();

            // Invoke the script the plugin registered and confirm the extra argument is forwarded.
            $run = new Process([$composer, 'run-script', 'model:gen', '--', '--flag', 'two words'], $dir);
            $run->setTimeout(60);
            $run->mustRun();

            $this->assertStringContainsString('models:generate|--flag|two words', $run->getOutput());
        } finally {
            $this->deleteDirectory($dir);
        }
    }

    private function deleteDirectory(string $dir): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($iterator as $item) {
            $path = $item->getPathname();
            $item->isDir() && ! $item->isLink() ? @rmdir($path) : @unlink($path);
        }

        @rmdir($dir);
    }
}
