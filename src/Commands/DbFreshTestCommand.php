<?php

/**
 * Copyright (c) 2026 Munywele Consulting LTD. All rights reserved.
 * https://munywele.co.ke
 */

declare(strict_types=1);

namespace Masgeek\ArtisanToolkit\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

final class DbFreshTestCommand extends Command
{
    protected $signature = 'db:fresh-test
                            {--database= : Connection to use (defaults to the default connection)}
                            {--seed : Run the seeders after migrating}';

    protected $description = 'Run migrate:fresh, but only against a database that looks disposable';

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->components->error('Refusing to run in the production environment.');

            return self::FAILURE;
        }

        $connection = $this->option('database') ?: config('database.default');
        $database = (string) config("database.connections.{$connection}.database", '');

        if (! $this->isDisposable($database, (string) $connection)) {
            $this->components->error(
                "Refusing to wipe '{$database}' on connection '{$connection}': the database name does not match "
                .'artisan-toolkit.db_fresh_test.allowed_patterns ('.implode(', ', $this->patterns()).').'
            );

            return self::FAILURE;
        }

        return $this->call('migrate:fresh', array_filter([
            '--database' => $connection,
            '--seed' => (bool) $this->option('seed'),
            '--force' => true,
        ]));
    }

    private function isDisposable(string $database, string $connection): bool
    {
        if ($database === '') {
            return false;
        }

        $candidates = [$database];

        // Only SQLite databases are file paths; for other drivers the full name must match.
        if (config("database.connections.{$connection}.driver") === 'sqlite') {
            $candidates[] = pathinfo($database, PATHINFO_FILENAME);
        }

        foreach ($this->patterns() as $pattern) {
            foreach ($candidates as $candidate) {
                if (Str::is($pattern, $candidate)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function patterns(): array
    {
        return array_values(config('artisan-toolkit.db_fresh_test.allowed_patterns', []));
    }
}
