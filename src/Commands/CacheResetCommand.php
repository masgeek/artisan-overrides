<?php

/**
 * Copyright (c) 2026 Munywele Consulting LTD. All rights reserved.
 * https://munywele.co.ke
 */

declare(strict_types=1);

namespace Masgeek\ArtisanToolkit\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

final class CacheResetCommand extends Command
{
    protected $signature = 'cache:reset
                            {--phpstan : Also delete the PHPStan result cache directory}';

    protected $description = 'Clear config, route, view and event caches, optionally with the PHPStan result cache';

    public function handle(): int
    {
        $exit = $this->call('optimize:clear');

        if ($exit !== self::SUCCESS) {
            return $exit;
        }

        if ($this->option('phpstan')) {
            $path = config('artisan-toolkit.cache_reset.phpstan_cache_path') ?: sys_get_temp_dir().DIRECTORY_SEPARATOR.'phpstan';

            if (File::isDirectory($path)) {
                File::deleteDirectory($path);
                clearstatcache(true, $path);

                if (File::isDirectory($path)) {
                    $this->components->error("Could not delete PHPStan result cache: {$path}");

                    return self::FAILURE;
                }

                $this->components->info("Deleted PHPStan result cache: {$path}");
            } else {
                $this->components->info("No PHPStan result cache found at {$path}");
            }
        }

        return self::SUCCESS;
    }
}
