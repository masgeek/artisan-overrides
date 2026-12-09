<?php

/**
 * Copyright (c) 2026 Munywele Consulting LTD. All rights reserved.
 * https://munywele.co.ke
 */

declare(strict_types=1);

namespace Masgeek\ArtisanToolkit\Composer;

use Composer\Composer;
use Composer\IO\IOInterface;
use Composer\Plugin\PluginInterface;
use Masgeek\ArtisanToolkit\Support\Artisan;

/**
 * Registers short Composer script aliases for the most-used artisan-toolkit commands, so
 * `composer ide` works like `php artisan ide:helper`.
 *
 * Scripts your own composer.json already defines are never replaced. Extra arguments are passed
 * through (`composer model:gen -- --no-format`). Opt out with:
 *
 *   "extra": { "artisan-toolkit": { "aliases": false } }
 */
final class Plugin implements PluginInterface
{
    /**
     * Composer script name => artisan command.
     */
    public const ALIASES = [
        'artisan' => '',
        'ide' => 'ide:helper',
        'ide:generate' => 'ide-helper:generate',
        'ide:meta' => 'ide-helper:meta',
        'ide:models' => 'ide-helper:models --write',
        'model:gen' => 'models:generate',
        'cache:reset' => 'cache:reset',
        'migrate:check' => 'migrate:check',
        'db:fresh' => 'db:fresh-test',
        'test:changed' => 'test:changed',
        'dev:serve' => 'dev:serve',
        'env:diff' => 'env:diff',
        'env:fix' => 'env:fix',
        'config:diff' => 'config:diff',
        'schema:dump' => 'schema:dump',
    ];

    public function activate(Composer $composer, IOInterface $io): void
    {
        $package = $composer->getPackage();

        if (($package->getExtra()['artisan-toolkit']['aliases'] ?? true) === false) {
            return;
        }

        $scripts = $package->getScripts();
        $added = false;

        foreach (array_keys(self::ALIASES) as $name) {
            if (! array_key_exists($name, $scripts)) {
                $scripts[$name] = [Artisan::class.'::run'];
                $added = true;
            }
        }

        if ($added) {
            $package->setScripts($scripts);
        }
    }

    /**
     * Required by PluginInterface. Nothing to undo: the aliases only exist in memory for the current Composer run.
     */
    public function deactivate(Composer $composer, IOInterface $io): void {}

    /**
     * Required by PluginInterface. Nothing to clean up: the plugin writes no files outside vendor.
     */
    public function uninstall(Composer $composer, IOInterface $io): void {}
}
