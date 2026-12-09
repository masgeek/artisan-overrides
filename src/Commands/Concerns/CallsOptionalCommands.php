<?php

/**
 * Copyright (c) 2026 Munywele Consulting LTD. All rights reserved.
 * https://munywele.co.ke
 */

declare(strict_types=1);

namespace Masgeek\ArtisanToolkit\Commands\Concerns;

use Illuminate\Support\Facades\Process;
use Illuminate\Support\ServiceProvider;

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

    /**
     * Like callIfAvailable(), but runs the command in its own PHP process. A fresh process loads
     * the project's config and models as they are on disk, so classes rewritten by an earlier
     * step are not seen in their stale in-memory form.
     *
     * @param  list<string>  $options  CLI tokens such as '--write'.
     * @return int|null Exit code of the command, or null when it was skipped.
     */
    protected function callFresh(string $name, array $options, string $package): ?int
    {
        if (! $this->commandExists($name)) {
            $this->components->warn("Skipping {$name}: {$package} is not installed.");

            return null;
        }

        $result = Process::path(base_path())->forever()->run([PHP_BINARY, base_path('artisan'), $name, ...$options]);

        $this->output->write($result->output());
        $this->output->write($result->errorOutput());

        return $result->exitCode() ?? self::FAILURE;
    }

    /**
     * Tell the user whether their published config for a package drives the run or the package defaults do.
     * The file name comes from the package's own service provider, so it follows the package if it renames it.
     *
     * @param  string  $command  A command the package registers; nothing is reported when it is missing.
     * @param  string  $provider  The package's service provider class.
     * @param  string  $fallback  Config file name used when the provider declares no publishable config.
     */
    protected function reportPackageConfig(string $label, string $command, string $provider, string $fallback): void
    {
        if (! $this->commandExists($command)) {
            return;
        }

        $path = $this->publishedConfigPath($provider, $fallback);
        $name = 'config/'.basename($path);

        if (is_file($path)) {
            $this->components->info("{$label}: using your published {$name}.");
        } else {
            $this->components->info("{$label}: {$name} is not published, using package defaults (php artisan vendor:publish --provider=\"{$provider}\").");
        }
    }

    protected function reportIdeHelperConfig(): void
    {
        $this->reportPackageConfig('ide-helper', 'ide-helper:models', 'Barryvdh\LaravelIdeHelper\IdeHelperServiceProvider', 'ide-helper.php');
    }

    protected function reportModelGeneratorConfig(): void
    {
        $this->reportPackageConfig('code:models', 'code:models', 'Reliese\Coders\CodersServiceProvider', 'models.php');
    }

    /**
     * Where a package publishes its config file, as declared by its service provider.
     */
    protected function publishedConfigPath(string $provider, string $fallback): string
    {
        foreach (ServiceProvider::pathsToPublish($provider) as $destination) {
            if (is_string($destination) && dirname($destination) === rtrim(config_path(), '/\\') && str_ends_with($destination, '.php')) {
                return $destination;
            }
        }

        return config_path($fallback);
    }

    /**
     * CLI options for ide-helper:models from artisan-toolkit.ide_helper.models_options.
     *
     * @return list<string>
     */
    protected function ideModelsOptions(): array
    {
        $options = config('artisan-toolkit.ide_helper.models_options', ['--write']);

        return is_array($options)
            ? array_values(array_filter($options, static fn ($option): bool => is_string($option) && $option !== ''))
            : ['--write'];
    }
}
