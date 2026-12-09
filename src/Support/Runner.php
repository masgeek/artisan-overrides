<?php

/**
 * Copyright (c) 2026 Munywele Consulting LTD. All rights reserved.
 * https://munywele.co.ke
 */

declare(strict_types=1);

namespace Masgeek\ArtisanToolkit\Support;

use Composer\Script\Event;
use RuntimeException;

/**
 * Runs shell commands for Composer scripts with one shared execution path and error format.
 */
final class Runner
{
    /**
     * Run commands in sequence; a non-zero exit throws so the Composer script chain aborts cleanly.
     *
     * @param  list<string>  $commands
     */
    public static function run(Event $event, array $commands): void
    {
        $io = $event->getIO();

        foreach ($commands as $command) {
            $io->write("<info>></info> <comment>{$command}</comment>");

            passthru($command, $exitCode);

            if ($exitCode !== 0) {
                throw new RuntimeException("Command failed with exit code {$exitCode}: {$command}");
            }
        }
    }

    /**
     * Extra CLI arguments passed after `--`, shell-escaped, with a leading space (empty when none).
     */
    public static function args(Event $event): string
    {
        $args = array_map(static fn (string $arg): string => escapeshellarg($arg), $event->getArguments());

        return $args === [] ? '' : ' '.implode(' ', $args);
    }
}
