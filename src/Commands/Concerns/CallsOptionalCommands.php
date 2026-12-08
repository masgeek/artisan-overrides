<?php

/**
 * Copyright (c) 2026 Munywele Consulting LTD. All rights reserved.
 * https://munywele.co.ke
 */

declare(strict_types=1);

namespace Masgeek\ArtisanToolkit\Commands\Concerns;

/**
 * Lets a command call another Artisan command that may come from an optional package.
 */
trait CallsOptionalCommands
{
    /**
     * Whether a command with this name is registered with the console application.
     */
    protected function commandExists(string $name): bool
    {
        return array_key_exists($name, $this->getApplication()?->all() ?? []);
    }

    /**
     * Call a command when it is registered; warn and return null when it is not.
     *
     * @param  array<string, mixed>  $arguments
     * @return int|null Exit code of the command, or null when it was skipped.
     */
    protected function callIfAvailable(string $name, array $arguments, string $package): ?int
    {
        if (! $this->commandExists($name)) {
            $this->components->warn("Skipping {$name}: {$package} is not installed.");

            return null;
        }

        return $this->call($name, $arguments);
    }
}
