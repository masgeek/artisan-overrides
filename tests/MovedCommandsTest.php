<?php

namespace Masgeek\ArtisanToolkit\Tests;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

class MovedCommandsTest extends TestCase
{
    /** @var list<string> */
    public static array $calls = [];

    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();

        self::$calls = [];
        $this->tempDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'moved-commands-'.uniqid();
        File::ensureDirectoryExists($this->tempDir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tempDir);
        putenv('DEV_PORT');

        parent::tearDown();
    }

    /**
     * Register a stand-in for a command that comes from another package.
     *
     * @param  array<string>  $options  Option definitions, e.g. ['write', 'port=']
     */
    private function fakeCommand(string $name, array $options = [], int $exit = 0): void
    {
        $definition = $name.implode('', array_map(fn ($o) => ' {--'.$o.'}', $options));

        $command = new class($definition, $exit) extends Command
        {
            public function __construct(string $signature, private int $exit = 0)
            {
                $this->signature = $signature;
                parent::__construct();
            }

            public function handle(): int
            {
                MovedCommandsTest::$calls[] = $this->getName().' '.json_encode($this->options());

                return $this->exit;
            }
        };

        Artisan::registerCommand($command);
    }

    // cache:reset -------------------------------------------------------------

    public function test_cache_reset_only_deletes_phpstan_cache_with_the_flag(): void
    {
        $cache = $this->tempDir.'/phpstan';
        File::ensureDirectoryExists($cache);
        File::put($cache.'/result.cache', 'x');
        config()->set('artisan-toolkit.cache_reset.phpstan_cache_path', $cache);

        $this->artisan('cache:reset')->assertExitCode(0);
        $this->assertDirectoryExists($cache);

        $this->artisan('cache:reset', ['--phpstan' => true])->assertExitCode(0);
        $this->assertDirectoryDoesNotExist($cache);
    }

    // db:fresh-test -----------------------------------------------------------

    public function test_db_fresh_test_refuses_databases_that_do_not_look_disposable(): void
    {
        config()->set('database.connections.testing.database', 'myapp_production');

        $this->artisan('db:fresh-test')
            ->expectsOutputToContain('Refusing to wipe')
            ->assertExitCode(1);
    }

    public function test_db_fresh_test_refuses_an_empty_database_name(): void
    {
        config()->set('database.connections.testing.database', '');

        $this->artisan('db:fresh-test')->assertExitCode(1);
    }

    public function test_db_fresh_test_refuses_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('db:fresh-test')
            ->expectsOutputToContain('production')
            ->assertExitCode(1);
    }

    public function test_db_fresh_test_runs_against_a_disposable_database(): void
    {
        $this->fakeCommand('migrate:fresh', ['database=', 'seed', 'force']);
        config()->set('database.connections.testing.database', ':memory:');

        $this->artisan('db:fresh-test', ['--seed' => true])->assertExitCode(0);

        $this->assertCount(1, self::$calls);
        $this->assertStringContainsString('"database":"testing"', self::$calls[0]);
        $this->assertStringContainsString('"seed":true', self::$calls[0]);
        $this->assertStringContainsString('"force":true', self::$calls[0]);
    }

    public function test_db_fresh_test_matches_the_sqlite_file_name_without_extension(): void
    {
        config()->set('database.connections.testing.database', $this->tempDir.'/blog_test.sqlite');
        $this->fakeCommand('migrate:fresh', ['database=', 'seed', 'force']);

        $this->artisan('db:fresh-test')->assertExitCode(0);

        $this->assertCount(1, self::$calls);
    }

    public function test_db_fresh_test_does_not_strip_extensions_for_non_sqlite_databases(): void
    {
        config()->set('database.connections.testing.driver', 'pgsql');
        config()->set('database.connections.testing.database', 'customers_test.archive');
        $this->fakeCommand('migrate:fresh', ['database=', 'seed', 'force']);

        $this->artisan('db:fresh-test')->assertExitCode(1);

        $this->assertCount(0, self::$calls);
    }

    public function test_models_generate_stops_when_code_models_fails(): void
    {
        $this->fakeCommand('code:models', [], 1);
        $this->fakeCommand('ide-helper:models', ['write']);

        $this->artisan('models:generate', ['--no-format' => true])
            ->expectsOutputToContain('code:models failed')
            ->assertExitCode(1);

        $this->assertCount(1, self::$calls);
    }

    public function test_test_changed_uses_relative_nul_separated_git_output_and_quoted_runner_args(): void
    {
        $this->projectWithTests();
        config()->set('artisan-toolkit.test_changed.runner', 'run-tests --configuration "phpunit local.xml"');
        Process::fake([
            '*diff*' => Process::result("tests/Feature/LoginTest.php\0"),
            '*ls-files*' => Process::result(''),
            '*run-tests*' => Process::result('ok'),
        ]);

        $this->artisan('test:changed')->assertExitCode(0);

        Process::assertRan(fn ($p) => in_array('--relative', $p->command, true) && in_array('-z', $p->command, true));
        Process::assertRan(fn ($p) => $p->command === ['run-tests', '--configuration', 'phpunit local.xml', 'tests/Feature/LoginTest.php']);
    }

    public function test_test_changed_accepts_the_runner_as_an_array(): void
    {
        $this->projectWithTests();
        config()->set('artisan-toolkit.test_changed.runner', ['run-tests', '--flag with space']);
        Process::fake([
            '*diff*' => Process::result("tests/Feature/LoginTest.php\0"),
            '*ls-files*' => Process::result(''),
            '*run-tests*' => Process::result('ok'),
        ]);

        $this->artisan('test:changed')->assertExitCode(0);

        Process::assertRan(fn ($p) => $p->command === ['run-tests', '--flag with space', 'tests/Feature/LoginTest.php']);
    }

    // migrate:check -----------------------------------------------------------

    public function test_migrate_check_fails_while_migrations_are_pending_and_passes_after_migrating(): void
    {
        $migrations = $this->tempDir.'/migrations';
        File::ensureDirectoryExists($migrations);
        File::put($migrations.'/2026_01_01_000000_create_things_table.php', <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void {}

    public function down(): void {}
};
PHP);

        $this->artisan('migrate:check', ['--path' => [$migrations], '--realpath' => true])
            ->expectsOutputToContain('2026_01_01_000000_create_things_table')
            ->assertExitCode(1);

        $this->artisan('migrate:install')->assertExitCode(0);
        DB::table('migrations')->insert(['migration' => '2026_01_01_000000_create_things_table', 'batch' => 1]);

        $this->artisan('migrate:check', ['--path' => [$migrations], '--realpath' => true])
            ->expectsOutputToContain('No pending migrations')
            ->assertExitCode(0);
    }

    // test:changed ------------------------------------------------------------

    private function projectWithTests(): void
    {
        File::ensureDirectoryExists($this->tempDir.'/tests/Unit/Services');
        File::put($this->tempDir.'/tests/Unit/Services/BillingTest.php', '<?php');
        File::ensureDirectoryExists($this->tempDir.'/tests/Feature');
        File::put($this->tempDir.'/tests/Feature/LoginTest.php', '<?php');

        config()->set('artisan-toolkit.test_changed.root', $this->tempDir);
        config()->set('artisan-toolkit.test_changed.runner', 'run-tests');
    }

    public function test_test_changed_maps_sources_and_changed_tests(): void
    {
        $this->projectWithTests();
        Process::fake([
            '*diff*' => Process::result("app/Services/Billing.php\0tests/Feature/LoginTest.php\0README.md\0app/Missing.php\0"),
            '*ls-files*' => Process::result(''),
            '*run-tests*' => Process::result('ok'),
        ]);

        $this->artisan('test:changed')->assertExitCode(0);

        Process::assertRan(fn ($p) => $p->command === ['run-tests', 'tests/Unit/Services/BillingTest.php']);
        Process::assertRan(fn ($p) => $p->command === ['run-tests', 'tests/Feature/LoginTest.php']);
        Process::assertRanTimes(fn ($p) => $p->command[0] === 'run-tests', 2);
    }

    public function test_test_changed_dry_run_does_not_run_tests(): void
    {
        $this->projectWithTests();
        Process::fake([
            '*diff*' => Process::result("app/Services/Billing.php\0"),
            '*ls-files*' => Process::result(''),
        ]);

        $this->artisan('test:changed', ['--dry-run' => true])
            ->expectsOutputToContain('tests/Unit/Services/BillingTest.php')
            ->assertExitCode(0);

        Process::assertNotRan(fn ($p) => $p->command[0] === 'run-tests');
    }

    public function test_test_changed_reports_when_nothing_is_related(): void
    {
        $this->projectWithTests();
        Process::fake([
            '*diff*' => Process::result("README.md\0"),
            '*ls-files*' => Process::result(''),
        ]);

        $this->artisan('test:changed')
            ->expectsOutputToContain('No changed tests')
            ->assertExitCode(0);
    }

    public function test_test_changed_fails_when_a_test_fails_or_git_fails(): void
    {
        $this->projectWithTests();
        Process::fake([
            '*diff*' => Process::result("app/Services/Billing.php\0"),
            '*ls-files*' => Process::result(''),
            '*run-tests*' => Process::result('boom', exitCode: 1),
        ]);

        $this->artisan('test:changed')->assertExitCode(1);

        Process::fake(['*diff*' => Process::result('fatal', exitCode: 128)]);

        $this->artisan('test:changed')->assertExitCode(1);
    }

    // ide:helper --------------------------------------------------------------

    public function test_ide_helper_skips_when_the_package_is_missing(): void
    {
        $this->artisan('ide:helper')
            ->expectsOutputToContain('barryvdh/laravel-ide-helper is not installed')
            ->assertExitCode(0);
    }

    public function test_ide_helper_runs_every_step_when_available(): void
    {
        $this->fakeCommand('ide-helper:generate');
        $this->fakeCommand('ide-helper:meta');
        $this->fakeCommand('ide-helper:models', ['write']);
        Process::fake();

        $this->artisan('ide:helper')->assertExitCode(0);

        Process::assertRanTimes(fn () => true, 3);
        Process::assertRan(fn ($p) => array_slice($p->command, 2) === ['ide-helper:generate']);
        Process::assertRan(fn ($p) => array_slice($p->command, 2) === ['ide-helper:meta']);
        Process::assertRan(fn ($p) => array_slice($p->command, 2) === ['ide-helper:models', '--write']);
    }

    public function test_ide_helper_models_options_come_from_config(): void
    {
        $this->fakeCommand('ide-helper:generate');
        $this->fakeCommand('ide-helper:meta');
        $this->fakeCommand('ide-helper:models', ['write']);
        config()->set('artisan-toolkit.ide_helper.models_options', ['--write', '--reset']);
        Process::fake();

        $this->artisan('ide:helper')->assertExitCode(0);

        Process::assertRan(fn ($p) => array_slice($p->command, 2) === ['ide-helper:models', '--write', '--reset']);
    }

    public function test_ide_helper_reports_whether_the_config_is_published(): void
    {
        $this->fakeCommand('ide-helper:generate');
        $this->fakeCommand('ide-helper:meta');
        $this->fakeCommand('ide-helper:models', ['write']);
        Process::fake();

        $path = config_path('ide-helper.php');
        $this->assertFileDoesNotExist($path);

        $this->artisan('ide:helper')->expectsOutputToContain('config/ide-helper.php is not published')->assertExitCode(0);

        file_put_contents($path, '<?php return [];');

        try {
            $this->artisan('ide:helper')->expectsOutputToContain('using your published config/ide-helper.php')->assertExitCode(0);
        } finally {
            unlink($path);
        }
    }

    public function test_a_failing_fresh_step_stops_ide_helper(): void
    {
        $this->fakeCommand('ide-helper:generate');
        $this->fakeCommand('ide-helper:meta');
        Process::fake(['*' => Process::result('', 'boom', 2)]);

        $this->artisan('ide:helper')->expectsOutputToContain('ide-helper:generate failed')->assertExitCode(2);
    }

    public function test_ide_helper_can_skip_the_models_step(): void
    {
        $this->fakeCommand('ide-helper:generate');
        $this->fakeCommand('ide-helper:meta');
        $this->fakeCommand('ide-helper:models', ['write']);
        Process::fake();

        $this->artisan('ide:helper', ['--no-models' => true])->assertExitCode(0);

        Process::assertRanTimes(fn () => true, 2);
    }

    // models:generate ---------------------------------------------------------

    public function test_models_generate_skips_missing_steps_with_warnings(): void
    {
        $this->artisan('models:generate')
            ->expectsOutputToContain('Skipping code:models')
            ->expectsOutputToContain('Skipping ide-helper:models')
            ->assertExitCode(0);
    }

    public function test_models_generate_runs_available_steps_in_order(): void
    {
        $this->fakeCommand('code:models');
        $this->fakeCommand('ide-helper:models', ['write']);
        Process::fake();

        $this->artisan('models:generate', ['--no-format' => true])->assertExitCode(0);

        $this->assertCount(1, self::$calls);
        $this->assertStringStartsWith('code:models', self::$calls[0]);
        Process::assertRanTimes(fn ($p) => array_slice($p->command, 2) === ['ide-helper:models', '--write'], 1);
    }

    // dev:serve ---------------------------------------------------------------

    public function test_dev_serve_uses_dev_port_and_configured_host(): void
    {
        $this->fakeCommand('serve', ['host=', 'port=']);
        putenv('DEV_PORT=9123');
        config()->set('artisan-toolkit.dev_serve.host', '0.0.0.0');

        $this->artisan('dev:serve')->assertExitCode(0);

        $this->assertStringContainsString('"host":"0.0.0.0"', self::$calls[0]);
        $this->assertStringContainsString('"port":9123', self::$calls[0]);
    }

    public function test_dev_serve_option_wins_over_environment_and_defaults_to_8000(): void
    {
        $this->fakeCommand('serve', ['host=', 'port=']);
        putenv('DEV_PORT=9123');

        $this->artisan('dev:serve', ['--port' => 7000, '--host' => 'localhost'])->assertExitCode(0);
        $this->assertStringContainsString('"port":7000', self::$calls[0]);

        putenv('DEV_PORT');
        $this->artisan('dev:serve')->assertExitCode(0);
        $this->assertStringContainsString('"port":8000', self::$calls[1]);
    }
}
