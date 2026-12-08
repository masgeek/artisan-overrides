<?php

/**
 * Copyright (c) 2026 Munywele Consulting LTD. All rights reserved.
 * https://munywele.co.ke
 */

declare(strict_types=1);

namespace Masgeek\ArtisanToolkit\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

final class TestChangedCommand extends Command
{
    protected $signature = 'test:changed
                            {--base=HEAD : Git ref to compare against}
                            {--dry-run : List the test files without running them}';

    protected $description = 'Run only the tests related to files changed since a git ref';

    public function handle(): int
    {
        $root = $this->root();
        $changed = $this->changedFiles($root, (string) $this->option('base'));

        if ($changed === null) {
            $this->components->error('Could not read changes from git.');

            return self::FAILURE;
        }

        $tests = $this->relatedTests($root, $changed);

        if ($tests === []) {
            $this->components->info('No changed tests or related tests found.');

            return self::SUCCESS;
        }

        foreach ($tests as $test) {
            $this->line("  {$test}");
        }

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        $runner = $this->runner($root);
        $exit = self::SUCCESS;

        foreach ($tests as $test) {
            $result = Process::path($root)->forever()->run([...$runner, $test], function (string $type, string $output): void {
                $this->output->write($output);
            });

            if ($result->failed()) {
                $exit = self::FAILURE;
            }
        }

        return $exit;
    }

    private function root(): string
    {
        return rtrim((string) (config('artisan-toolkit.test_changed.root') ?: base_path()), '/\\');
    }

    /**
     * @return list<string>|null Paths relative to the root, with forward slashes.
     */
    private function changedFiles(string $root, string $base): ?array
    {
        $files = [];

        $diff = Process::path($root)->run(['git', 'diff', '-z', '--relative', '--name-only', '--diff-filter=ACMR', $base]);
        if ($diff->failed()) {
            return null;
        }

        $untracked = Process::path($root)->run(['git', 'ls-files', '-z', '--others', '--exclude-standard']);

        foreach ([$diff->output(), $untracked->successful() ? $untracked->output() : ''] as $output) {
            foreach (explode("\0", $output) as $line) {
                $line = str_replace('\\', '/', trim($line));
                if ($line !== '' && str_ends_with($line, '.php')) {
                    $files[$line] = true;
                }
            }
        }

        return array_keys($files);
    }

    /**
     * @param  list<string>  $changed
     * @return list<string>
     */
    private function relatedTests(string $root, array $changed): array
    {
        $testDirs = (array) config('artisan-toolkit.test_changed.test_dirs', ['tests/Unit', 'tests/Feature']);
        $sourceDirs = (array) config('artisan-toolkit.test_changed.source_dirs', ['app', 'src']);
        $tests = [];

        foreach ($changed as $file) {
            if (str_ends_with($file, 'Test.php') && $this->under($file, ['tests'])) {
                if (is_file($root.'/'.$file)) {
                    $tests[$file] = true;
                }

                continue;
            }

            foreach ($sourceDirs as $sourceDir) {
                $prefix = trim($sourceDir, '/').'/';

                if (! str_starts_with($file, $prefix)) {
                    continue;
                }

                $relative = substr($file, strlen($prefix), -strlen('.php'));

                foreach ($testDirs as $testDir) {
                    $candidate = trim($testDir, '/').'/'.$relative.'Test.php';

                    if (is_file($root.'/'.$candidate)) {
                        $tests[$candidate] = true;
                    }
                }
            }
        }

        return array_keys($tests);
    }

    /**
     * @param  list<string>  $dirs
     */
    private function under(string $file, array $dirs): bool
    {
        foreach ($dirs as $dir) {
            if (str_starts_with($file, trim($dir, '/').'/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function runner(string $root): array
    {
        $configured = config('artisan-toolkit.test_changed.runner');

        // An array is used verbatim; a string is split on whitespace but keeps "quoted args" together.
        if (is_array($configured) && $configured !== []) {
            return array_values(array_map('strval', $configured));
        }

        if (is_string($configured) && trim($configured) !== '') {
            preg_match_all('/"([^"]*)"|\'([^\']*)\'|(\S+)/', $configured, $m, PREG_SET_ORDER);

            return array_map(fn (array $x) => ($x[3] ?? '') !== '' ? $x[3] : (($x[2] ?? '') !== '' ? $x[2] : $x[1]), $m);
        }

        $pest = $root.'/vendor/bin/pest';

        return [PHP_BINARY, is_file($pest) ? $pest : $root.'/vendor/bin/phpunit'];
    }
}
