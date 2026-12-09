<?php

/**
 * Copyright (c) 2026 Munywele Consulting LTD. All rights reserved.
 * https://munywele.co.ke
 */

declare(strict_types=1);

namespace Masgeek\ArtisanToolkit\Commands;

use Illuminate\Console\Command;
use Masgeek\ArtisanToolkit\Commands\Concerns\CallsOptionalCommands;

final class IdeHelperCommand extends Command
{
    use CallsOptionalCommands;

    private const PACKAGE = 'barryvdh/laravel-ide-helper';

    protected $signature = 'ide:helper
                            {--no-models : Skip the model annotations step}';

    protected $description = 'Run ide-helper generate, meta and models --write (skipped when the package is missing)';

    public function handle(): int
    {
        $this->reportIdeHelperConfig();

        $steps = [
            ['ide-helper:generate', []],
            ['ide-helper:meta', []],
        ];

        if (! $this->option('no-models')) {
            $steps[] = ['ide-helper:models', $this->ideModelsOptions()];
        }

        foreach ($steps as [$name, $options]) {
            $exit = $this->callFresh($name, $options, self::PACKAGE);

            if ($exit !== null && $exit !== self::SUCCESS) {
                $this->components->error("{$name} failed.");

                return $exit;
            }
        }

        return self::SUCCESS;
    }
}
