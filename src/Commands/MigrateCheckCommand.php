<?php

/**
 * Copyright (c) 2026 Munywele Consulting LTD. All rights reserved.
 * https://munywele.co.ke
 */

declare(strict_types=1);

namespace Masgeek\ArtisanToolkit\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Migrations\Migrator;

final class MigrateCheckCommand extends Command
{
    protected $signature = 'migrate:check
                            {--database= : Connection to check}
                            {--path=* : Migration path(s) to check instead of the defaults}
                            {--realpath : Treat --path values as absolute paths}';

    protected $description = 'Exit non-zero when there are pending migrations (for CI)';

    public function handle(Migrator $migrator): int
    {
        if ($this->option('database')) {
            $migrator->setConnection($this->option('database'));
        }

        $paths = $this->paths($migrator);
        $files = $migrator->getMigrationFiles($paths);

        $ran = $migrator->repositoryExists() ? $migrator->getRepository()->getRan() : [];
        $pending = array_values(array_diff(array_keys($files), $ran));

        if ($pending === []) {
            $this->components->info('No pending migrations.');

            return self::SUCCESS;
        }

        $this->components->error(count($pending).' pending migration(s):');

        foreach ($pending as $name) {
            $this->line("  {$name}");
        }

        return self::FAILURE;
    }

    /**
     * @return list<string>
     */
    private function paths(Migrator $migrator): array
    {
        $given = (array) $this->option('path');

        if ($given !== []) {
            return array_map(
                fn (string $path) => $this->option('realpath') ? $path : base_path($path),
                $given,
            );
        }

        return array_merge($migrator->paths(), [database_path('migrations')]);
    }
}
