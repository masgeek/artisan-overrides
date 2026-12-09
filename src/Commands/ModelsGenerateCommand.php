<?php

/**
 * Copyright (c) 2026 Munywele Consulting LTD. All rights reserved.
 * https://munywele.co.ke
 */

declare(strict_types=1);

namespace Masgeek\ArtisanToolkit\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Masgeek\ArtisanToolkit\Commands\Concerns\CallsOptionalCommands;

final class ModelsGenerateCommand extends Command
{
    use CallsOptionalCommands;

    protected $signature = 'models:generate
                            {--no-format : Skip the Pint formatting step}';

    protected $description = 'Regenerate models (code:models), annotate them (ide-helper:models), refresh the IDE meta file (ide-helper:meta) and format them with Pint';

    public function handle(): int
    {
        $generated = $this->callIfAvailable('code:models', [], 'a package that registers code:models');

        if ($generated !== null && $generated !== self::SUCCESS) {
            $this->components->error('code:models failed.');

            return $generated;
        }

        $annotated = $this->callIfAvailable('ide-helper:models', ['--write' => true], 'barryvdh/laravel-ide-helper');

        if ($annotated !== null && $annotated !== self::SUCCESS) {
            $this->components->error('ide-helper:models failed.');

            return $annotated;
        }

        $meta = $this->callIfAvailable('ide-helper:meta', [], 'barryvdh/laravel-ide-helper');

        if ($meta !== null && $meta !== self::SUCCESS) {
            $this->components->error('ide-helper:meta failed.');

            return $meta;
        }

        if ($this->option('no-format')) {
            return self::SUCCESS;
        }

        return $this->format();
    }

    private function format(): int
    {
        $pint = base_path('vendor/bin/pint');

        if (! is_file($pint)) {
            $this->components->warn('Skipping format: laravel/pint is not installed.');

            return self::SUCCESS;
        }

        $dir = (string) (config('artisan-toolkit.paths.model_scan.0') ?? 'app/Models');
        $result = Process::path(base_path())->run([PHP_BINARY, $pint, $dir]);

        $this->output->write($result->output());

        return $result->successful() ? self::SUCCESS : self::FAILURE;
    }
}
