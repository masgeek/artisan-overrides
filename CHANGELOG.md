# Changelog

All notable changes to this project are documented in this file.

## [Unreleased]

_No notable changes._

## [3.1.0] - 2026-12-08

### ✨ Features

- add dependabot configuration for automated dependency updates (d0bfb47)
- add pull request template for automated release process (179db37)
- **commands:** add cache:reset, db:fresh-test, migrate:check, test:changed, ide:helper, models:generate, dev:serve (3d44bfc)
- **commands:** register env:fix command (09db890)
- **commands:** register env:fix command (71dfad3)
- **commands:** add env:fix command (4a9a8e2)
- **commands:** register env:fix command (e095689)
- **commands:** add model:fillable-audit and env:diff (9c30b4d)
- **schema:dump:** support schema-agnostic dumps (b9efbb5)
- **commands:** enrich relation, route, config and unused-column tooling (ae36533)
- **generators:** add dry-run, force, request inference and scaffold extras (8791404)

### 🐛 Bug fixes

- update coverage badge script to use array format (3ca882d)
- remove npm dependency configuration from dependabot settings (88dd049)
- update client-id variable in next-release workflow (f1ca34e)
- update client-id variable in PR automation workflow (a9f1a1a)
- address review feedback on moved commands (d88a717)
- **key:generate:** point dry-run output at --apply (86e6f85)

### 📝 Documentation

- document new command options and correct inaccuracies (c7f1752)

### 🛠️ Build

- allow infection ^0.32 so PHP 8.2 resolves (2774925)

## [3.0.0] - 2026-10-09

### ⚠️ BREAKING CHANGES

- **generators:** resolve all output paths and namespaces from config — make:resource-full now writes its collection to `paths.resource_collections` (default `app/Http/Resources/Collections`) instead of `app/Http/Resources/Collection`.
- **config:** replace model_scan_paths with unified paths and base_classes maps — rename `model_scan_paths` to `paths.model_scan` in your published `config/artisan-toolkit.php`.
- **commands:** add queues:list, queues:clear, and queues:listen commands — Users must define queues in `artisan-toolkit.queues` configuration.

### ✨ Features

- Add new commands to ArtisanToolkitServiceProvider (d08c32c)
- **model:find-unused:** enhance command with advanced options and robustness (22939a0)
- **config:diff:** load defaults from the shipped config to avoid drift (58bb4b4)
- **model:analyze:** resolve models from FQCN, short name, or table name (62ebba1)
- **config:** replace model_scan_paths with unified paths and base_classes maps (7502344)
- **config:** add support for defining multiple queue priorities (89c2efa)
- add DTO, Service, API endpoint, config diff, status, and other utility commands (13f7eaf)
- **model:** enhance relations table, add analyze command and improve orphan pruning (c661936)
- **make:api-scaffold:** add validation requests and interactive prompts (40c2266)
- **make:enum:** add interactive prompts and DB-driven case generation via --table (67d9c29)
- **key-generate:** implement safe-by-default rotation with --apply flag and dry-run (6ef95c7)
- **commands:** add queues:list, queues:clear, and queues:listen commands (67777a3)
- **config:** add support for managing queues with `queues` command (3a5014d)

### 🐛 Bug fixes

- **queues:list:** emit one line per queue instead of a single joined string (e5e55d2)
- **model:analyze:** locate models by file in scan paths instead of guessing namespaces (7850a1e)
- **db:seed-partial:** instantiate the seeder instead of dispatching a static call (4a37aa5)
- **tests:** update `key:generate` tests to include `--apply` flag (5f07a1a)

### ♻️ Refactoring

- **generators:** resolve all output paths and namespaces from config (45e8bb8)
- Refactor TestCase to include new command (c619b4a)
- Refactor MakeApiScaffoldCommandTest to append route when no anchor is present (e5f2c45)
- Refactor MakeApiScaffoldCommand to use correct variable name (6ba3e40)
- Refactor ConfigDiffCommand to include sensitive key masking (f17ed95)
- Refactor artisan-toolkit config to include new commands (a8138f3)
- **model:prune-orphaned:** read scan paths and search root from config (1618fbb)
- **queues:** split QueuesCommand into prefixed commands (listen, clear, list) (9418582)

### 📝 Documentation

- note that test:coverage enables Xdebug coverage mode itself (9d488cc)
- rewrite README, DEVELOPMENT and AGENTS guides (7ae0e34)
- **model:prune-orphaned:** correct stale --path help text (c2a4636)
- update README with new commands and configuration details (68dc4e9)
- **agents:** refine architecture and workflow details (60beeb4)
- **development:** add guidelines for local package testing (5ced387)

### 🛠️ Build

- enable Xdebug coverage mode in the test:coverage script (f08d311)

## [2.0.1] - 2026-10-09

_No notable changes._

## [2.0.0] - 2026-07-30

### ⚠️ BREAKING CHANGES

- **key:generate:** add key storage path and interactive confirmation — key:generate now prompts for confirmation by default.

### ✨ Features

- **key:generate:** add --new flag for fresh application setup (c91e03b)
- **key:generate:** add key storage path and interactive confirmation (7eb8d0d)
- **commands:** add --reverse to key:generate for rolling back rotations (5c1346b)

### 🐛 Bug fixes

- **commands:** include working key in previous_keys during reverse (43a669b)

### 📝 Documentation

- update README with --reverse, --steps, and --no-env-file options (ecd33da)

## [1.4.0] - 2026-07-22

### ✨ Features

- **commands:** handle Docker/readonly .env in key:generate (250e8d2)

### 🐛 Bug fixes

- **commands:** fail early in key:generate when no models configured (3f9fc75)

## [1.3.0] - 2026-07-22

### ✨ Features

- **workflows:** add check for existing PR in next-release workflow (7ea5b56)
- **commands:** add key:generate override with configurable model re-encryption (6edccd3)

### 🐛 Bug fixes

- **commands:** add --without-migration-data option to schema:dump (4bab97f)

### Other changes

- Update actions/cache action to v6 (a13708f)
- Update actions/checkout action to v7 (9188876)
- Update devops-infra/action-pull-request action to v1.2.3 (d004fff)

## [1.2.0] - 2026-05-28

### ✨ Features

- **prune-orphaned:** support multiple scan paths and config-driven defaults (9f21aba)

### 🐛 Bug fixes

- **tests:** correct collection path and add missing docblocks (e683215)
- **commands:** correct namespace and path for Collection resources (109a33d)

### 📝 Documentation

- document model_scan_paths config and prune-orphaned usage (bcd10b8)

### Other changes

- Update devops-infra/action-pull-request action to v1.2.1 (11f4f00)
- :sparkles: Add verbose mode to `prune-orphaned` command (af6e87d)
- Update devops-infra/action-pull-request action to v1.1.1 (077af21)

## [1.1.0] - 2026-05-12

### ✨ Features

- **commands:** add model:prune-orphaned command (d9df526)

### 📝 Documentation

- expand commit conventions in AGENTS.md with breaking change and split guidance (4005f6f)
- add AGENTS.md with repo-specific guidance for AI agents (d1824ad)
- document make commands and simplify config example (d831b59)

### Other changes

- :rotating_light: Restrict PR automation trigger to `pull_request` events (cd628d4)

## [1.0.1] - 2026-05-11

### ✨ Features

- add make:enum command (70f9e5d)
- initial package — safe schema:dump --prune override (78d010c)

### 🐛 Bug fixes

- **deps:** update dependency laravel/framework to v13 (14f4221)

### ♻️ Refactoring

- rename package to masgeek/artisan-toolkit (70c486e)

### Other changes

- :bug: Fix typo in test file assertion (0e799fa)
- :construction_worker: Set timeout for unit-test workflow (1b6c70b)
- :rotating_light: Adjust unit-test workflow for enhanced concurrency management (6145906)
- :rotating_light: Add exception handling for FileNotFound scenarios in tests (5262aeb)
- :rotating_light: Update Laravel compatibility in composer.json (7efe589)
- :rotating_light: Update dev dependencies for Laravel and PHPUnit compatibility (468bed6)
- :rotating_light: Update artisan commands to return `int` status codes (5429b15)
- :rotating_light: Add tests for new artisan commands (1c81ccc)
- :rotating_light: Add test coverage for new artisan commands (c651ba9)
- :rotating_light: Add `make:repo` artisan command (57ecaec)
- :rotating_light: Add `make:resource-full` artisan command (211171a)
- :rotating_light: Add `make:api-scaffold` artisan command (831099b)
- :rotating_light: Add `model:relations` artisan command (48ab0a2)
- :rotating_light: Add new artisan commands to configuration (bf43318)
- Update devops-infra/action-pull-request action to v1 (e3f1df6)
- Update dependency phpunit/phpunit to v13 (b64ac5a)
- Update actions/upload-artifact action to v7 (9fbbede)
- Update actions/github-script action to v9 (4799c53)
- Update actions/checkout action to v6 (391b430)
- :rotating_light: Update Laravel compatibility constraints in composer.json (3c43116)
- :rotating_light: Update conditional triggers in bump-and-tag workflow (b908b1e)
- Update actions/cache action to v5 (b8a5794)
- Update ncipollo/release-action action to v1.21.0 (b7c1e15)
- :rotating_light: Update tag generation in bump-and-tag workflow (d0d1f83)
- :rotating_light: Adjust unit-test workflow coverage settings (abc497b)
- :rotating_light: Update coverage threshold and action in unit-test workflow (4933b21)
- :rotating_light: Update workflows to trigger version bump after tests (292243b)
- :rotating_light: Simplify unit-test workflow targeting PHP 8.4 only (0191d60)
- :rotating_light: Refactor unit-test workflow to simplify coverage tasks (dcfc0de)
- 🚀 Add GitHub Actions workflows for CI/CD automation (0e8e033)
- Add renovate.json (dec2a1e)
