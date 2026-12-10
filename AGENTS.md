# AGENTS.md — masgeek/artisan-toolkit

## Commands

```bash
composer test                 # phpunit, no coverage
composer test:coverage        # sets XDEBUG_MODE=coverage itself; needs the extension installed
vendor/bin/phpunit --filter X # single test
vendor/bin/pint --test        # check only (CI-style); `vendor/bin/pint` fixes
```

- CI runs PHPUnit on PHP 8.2–8.5 (`.github/workflows/unit-test.yml`); coverage + the 80% threshold are checked on every PHP version in the matrix.

## Architecture

- Laravel **library**, not an app. No `artisan` binary here — tests run via **Orchestra Testbench** (`DB_CONNECTION=testing`, SQLite in-memory, `APP_KEY` set in `phpunit.xml.dist`).
- `ArtisanToolkitServiceProvider` does **not** register commands straight from config. It merges its `$defaults` arrays with the user's published config:
  ```php
  array_merge($defaults['commands'], config('artisan-toolkit.commands', []))
  ```
  So new commands auto-register for existing users, user `false` wins, and user class replacements win.

## Gotchas that will bite you

- **A new command must be registered in TWO places**: `config/artisan-toolkit.php` (`commands` or `overrides`) **and** `src/ArtisanToolkitServiceProvider.php` (`$defaults[...]`). Missing the provider entry means users with a published config never get the command. Also update `README.md`/`DEVELOPMENT.md` when behavior changes.
- **`tests/TestCase.php` `defineEnvironment()`** sets a partial command config (not exhaustive). Provider merges defaults, so command resolution does not depend on that list; keep it aligned only when a test needs specific wiring.
- **`ConfigDiffCommand` requires the shipped config** (`require __DIR__.'/../../config/artisan-toolkit.php'`) rather than duplicating defaults — that is intentional, do not "clean it up" into a literal array.
- **`key:generate` is dry-run by default** and needs `--apply` to write. Breaking change from earlier versions.
- **`schema:dump`** includes the schema prefix (e.g. `public.`, `dbo.`) by default. Set `schema_dump_include_schema` to `false` in `config/artisan-toolkit.php` to generate schema-agnostic dumps that can be run against any database schema.
- **Heredoc interpolation trap**: `\$this->$repoVar->method()` parses as property access *on the string variable*. Use `{$repoVar}`. This silently emitted `$this->(` into generated code once already.
- **`ModelFindUnusedCommand` excludes the model's own file** from reference scanning, so a `$fillable` declaration can't mask a dead column. Preserve that.
- **Generators resolve paths/namespaces via `GeneratorPath`** (`src/Support/GeneratorPath.php`) — never call `app_path()` directly in a generator. The helper also derives the namespace from the configured path.
- **Stubs must `use` their base class and `extends` the short name.** A bare `extends BaseRepo` with no import generates an undefined-class file. `GeneratedCodeSyntaxTest` guards this.
- **Pint currently reports pre-existing formatting drift on this checkout** (many files; not just yours). Verify with `git stash` / `vendor/bin/pint --test` before assuming you introduced it.

## Conventions

- **No hardcoded paths or namespaces.** Read targets from `config('artisan-toolkit.paths.*')` and parents from `config('artisan-toolkit.base_classes.*')`.
- **Comment every config entry** in `config/artisan-toolkit.php` explaining what consumes it.
- Commands that shell out use `Illuminate\Support\Facades\Process` (tests `Process::fake()`; fake patterns match the quoted command line, e.g. `'*diff*'`). Optional-package commands use `Concerns\CallsOptionalCommands` (tests fake the other package's command; see `MovedCommandsTest::fakeCommand()`).
- Tests extend `tests/TestCase.php` (Orchestra Testbench), write to temp dirs, and clean up in `tearDown()`.

## Git

- Conventional Commits. Breaking changes: `feat!:` **and** a `BREAKING CHANGE:` footer, in an isolated commit.
- Branches: `main` (stable) ← `develop` (integration). PRs use `.github/PULL_REQUEST_TEMPLATE/release.md` checklist.
- `develop` push auto-PRs to `main` (`next-release.yml`); `main` push auto-tags and releases (`bump-and-tag.yml`, after UnitTests).

## Docs

- `README.md` — end-user docs: every command, option, and config key.
- `DEVELOPMENT.md` — local setup, path-repo symlink workflow, adding commands, conventions.

Update both when behaviour changes.