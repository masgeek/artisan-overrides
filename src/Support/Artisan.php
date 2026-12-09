<?php

/**
 * Copyright (c) 2026 Munywele Consulting LTD. All rights reserved.
 * https://munywele.co.ke
 */

declare(strict_types=1);

namespace Masgeek\ArtisanToolkit\Support;

use Composer\Script\Event;
use Masgeek\ArtisanToolkit\Composer\Plugin;
use RuntimeException;

/**
 * Composer script callback behind every alias in {@see Plugin::ALIASES}. The script name
 * (`$event->getName()`) selects the artisan command, so one callback serves all aliases.
 */
final class Artisan
{
    /**
     * Run the artisan command mapped to the invoked script, passing along any `--` arguments.
     * Prints a warning and skips when there is no artisan file in the project.
     */
    public static function run(Event $event): void
    {
        $command = self::commandFor($event->getName());

        if (! is_file(self::root().DIRECTORY_SEPARATOR.'artisan')) {
            $event->getIO()->writeError("<warning>Skipping '{$command}': artisan not found (not a Laravel project?).</warning>");

            return;
        }

        Runner::run($event, [trim("php artisan {$command}").Runner::args($event)]);
    }

    /**
     * The artisan command (and fixed options) an alias maps to.
     */
    public static function commandFor(string $script): string
    {
        if (! array_key_exists($script, Plugin::ALIASES)) {
            throw new RuntimeException("No artisan command is mapped to the '{$script}' script.");
        }

        return Plugin::ALIASES[$script];
    }

    private static function root(): string
    {
        return (string) getcwd();
    }
}
