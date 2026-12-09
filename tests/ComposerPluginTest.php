<?php

declare(strict_types=1);

namespace Masgeek\ArtisanToolkit\Tests;

use Composer\Composer;
use Composer\IO\IOInterface;
use Composer\Package\RootPackageInterface;
use Masgeek\ArtisanToolkit\Composer\Plugin;
use PHPUnit\Framework\TestCase;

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

        $this->assertSame(['@php artisan ide:helper'], $scripts['ide']);
        $this->assertSame(['@php artisan models:generate'], $scripts['model:gen']);
        $this->assertSame(['@php artisan db:fresh-test'], $scripts['db:fresh']);
        $this->assertSame(['@php artisan'], $scripts['artisan']);
        $this->assertCount(count(Plugin::ALIASES), $scripts);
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
}
