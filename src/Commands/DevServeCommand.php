<?php

/**
 * Copyright (c) 2026 Munywele Consulting LTD. All rights reserved.
 * https://munywele.co.ke
 */

declare(strict_types=1);

namespace Masgeek\ArtisanToolkit\Commands;

use Illuminate\Console\Command;

final class DevServeCommand extends Command
{
    protected $signature = 'dev:serve
                            {--host= : Host to bind (defaults to dev_serve.host)}
                            {--port= : Port to bind (defaults to the DEV_PORT env var, then dev_serve.port)}';

    protected $description = 'Run the built-in serve command with the port taken from DEV_PORT';

    public function handle(): int
    {
        $host = $this->option('host') ?: config('artisan-toolkit.dev_serve.host', '127.0.0.1');
        $port = $this->option('port') ?: (getenv('DEV_PORT') ?: config('artisan-toolkit.dev_serve.port', 8000));

        $this->components->info("Serving on http://{$host}:{$port}");

        return $this->call('serve', [
            '--host' => $host,
            '--port' => (int) $port,
        ]);
    }
}
