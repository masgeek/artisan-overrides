<?php

namespace Masgeek\ArtisanToolkit\Tests;

use Masgeek\ArtisanToolkit\ArtisanToolkitServiceProvider;
use Masgeek\ArtisanToolkit\Commands\ListModelRelationsCommand;
use Masgeek\ArtisanToolkit\Commands\MakeApiScaffoldCommand;
use Masgeek\ArtisanToolkit\Commands\MakeEnumCommand;
use Masgeek\ArtisanToolkit\Commands\MakeFullResourceCommand;
use Masgeek\ArtisanToolkit\Commands\MakeRepositoryCommand;
use Masgeek\ArtisanToolkit\Commands\MakeRequestCommand;
use Masgeek\ArtisanToolkit\Commands\ModelFillableAuditCommand;
use Masgeek\ArtisanToolkit\Commands\EnvDiffCommand;
use Masgeek\ArtisanToolkit\Commands\PruneOrphanedModelsCommand;
use Masgeek\ArtisanToolkit\Commands\RotateAppKey;
use Masgeek\ArtisanToolkit\Commands\SchemaDumpCommand;
use Masgeek\ArtisanToolkit\Commands\CacheResetCommand;
use Masgeek\ArtisanToolkit\Commands\DbFreshTestCommand;
use Masgeek\ArtisanToolkit\Commands\MigrateCheckCommand;
use Masgeek\ArtisanToolkit\Commands\TestChangedCommand;
use Masgeek\ArtisanToolkit\Commands\IdeHelperCommand;
use Masgeek\ArtisanToolkit\Commands\ModelsGenerateCommand;
use Masgeek\ArtisanToolkit\Commands\DevServeCommand;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            ArtisanToolkitServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        config()->set('artisan-toolkit.overrides', [
            'schema:dump' => SchemaDumpCommand::class,
            'key:generate' => RotateAppKey::class,
        ]);

        config()->set('artisan-toolkit.commands', [
            'make:enum' => MakeEnumCommand::class,
            'make:api-scaffold' => MakeApiScaffoldCommand::class,
            'make:resource-full' => MakeFullResourceCommand::class,
            'make:repo' => MakeRepositoryCommand::class,
            'make:request' => MakeRequestCommand::class,
            'model:relations' => ListModelRelationsCommand::class,
            'model:prune-orphaned' => PruneOrphanedModelsCommand::class,
            'model:fillable-audit' => ModelFillableAuditCommand::class,
            'env:diff' => EnvDiffCommand::class,
            'env:fix' => \Masgeek\ArtisanToolkit\Commands\EnvFixCommand::class,
            'cache:reset' => CacheResetCommand::class,
            'db:fresh-test' => DbFreshTestCommand::class,
            'migrate:check' => MigrateCheckCommand::class,
            'test:changed' => TestChangedCommand::class,
            'ide:helper' => IdeHelperCommand::class,
            'models:generate' => ModelsGenerateCommand::class,
            'dev:serve' => DevServeCommand::class,
        ]);
    }
}
