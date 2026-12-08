# Development

> Snapshot of the package as it stands today. Edit in place; never record what changed.

## Set up

```bash
git clone git@github.com:puncoz-official/laravel-repository.git
cd laravel-repository
composer install
```

You need PHP 8.2 or newer with the `pdo_sqlite` extension. Nothing else: the tests use an
in-memory SQLite database and the `array` and `file` cache stores.

`composer.lock` is git-ignored. `composer install` resolves the newest versions your PHP
allows, so two machines can have different Laravel versions installed — CI is what tests the
whole range.

Without a local PHP, the two scripts in the repository root run it in Docker:

```bash
./composer install     # the official composer image
./php vendor/bin/pest  # php:8.2-cli
```

## Commands

| Task | Command |
|---|---|
| Run the tests | `composer test` |
| Run one file or one test | `vendor/bin/pest tests/Feature/LaravelRepositoryTest.php` · `vendor/bin/pest --filter="paginates"` |
| Tests with coverage | `composer test-coverage` — needs Xdebug or PCOV |
| Static analysis | `composer analyse` |
| Code style | `php-cs-fixer fix --config=.php_cs.dist.php --allow-risky=yes` |

If PHPStan stops with a memory error, run it as
`vendor/bin/phpstan analyse --memory-limit=1G`.

On a PHP newer than the installed Laravel was written for, Pest reports each test as
"deprecated" because of deprecation notices raised inside the framework. The tests still pass;
it is not a failure of this package.

## Tests

| Path | Holds |
|---|---|
| `tests/TestCase.php` | The Testbench base case: registers the service provider, sets the SQLite connection, and provides `createBlogSchema()`, `useSandboxBasePath()` and `assertValidPhp()` |
| `tests/Pest.php` | Applies `TestCase` to every test |
| `tests/Unit/` | Classes that need no database: `CacheKey`, `CustomParamBag`, `DataArraySerializer` |
| `tests/Feature/LaravelRepositoryTest.php` | Every method of the base class, filters, scopes, soft deletes, transformers |
| `tests/Feature/CacheableRepositoryTest.php` | Caching and invalidation, on stores with and without tags |
| `tests/Feature/ServiceProviderTest.php` | Providers, commands, config merge and publish, aliases, bindings |
| `tests/Feature/Commands/` | One file per generator command |
| `tests/Fixtures/` | The `Post` and `Comment` models, repositories, filters, a transformer and enums the tests use |

Conventions:

- **A test is an `it('does something', …)`** whose name reads as a statement of behaviour.
- **Database tests call `$this->createBlogSchema()`** in `beforeEach` and create their rows
  there; the database is new for every test.
- **Generator tests call `$this->useSandboxBasePath()`**, which points the application at a
  temporary directory removed in `tearDown`, so nothing is written into Testbench's skeleton.
  `assertValidPhp()` checks that a generated file parses.
- **A new fixture goes in `tests/Fixtures/`**, in the folder for its kind.
- **Every change comes with tests** for the happy path and the obvious failures
  ([ADR-0004](adr/ADR-0004-tests-are-part-of-every-change.md)). A bug fix starts with a test
  that fails because of the bug.
- **A caching change is tested on both kinds of store.**

## Static analysis

`phpstan.neon.dist`: level 5 over `src/` and `config/`, with Larastan,
`checkOctaneCompatibility` and `checkModelProperties` on, and no baseline. Three errors are
ignored, each with its reason in the file: two in `src/Fractal/CustomScope.php` that come from
the class alias, and `trait.unused` for `CacheableRepository`, which only applications use.

Adding an ignore, a baseline, or changing the level is a tooling change and needs an ADR.

## Code style

`.php_cs.dist.php` configures PHP CS Fixer over `src/` and `tests/`: `@PSR12` plus short
arrays, alphabetical imports, no unused imports, a blank line before `return`, `throw`, `try`,
`break`, `continue` and `declare`, trailing commas in multiline lists, and one blank line
between methods.

PHP CS Fixer is not in `require-dev`. CI runs it and commits the result, so a contributor
without it installed does not need to run it. The `.stub` files are not PHP files and are not
formatted.

## Continuous integration

| Workflow | Runs on | Does |
|---|---|---|
| `run-tests.yml` | Push and pull request to `main` | Pest on every supported PHP and Laravel pair, with both lowest and stable dependencies; PHPStan on the stable ones |
| `phpstan.yml` | Push to any branch | PHPStan on PHP 8.4 with the newest dependencies |
| `php-cs-fixer.yml` | Push that touches a `.php` file | Runs PHP CS Fixer and commits `Fix styling` to the branch |
| `dependabot-auto-merge.yml` | Dependabot pull requests | Enables auto-merge for minor and patch updates |
| `update-changelog.yml` | A GitHub release being published | Writes the release notes into `CHANGELOG.md` and commits it to `main` |

### The test matrix

| Laravel | Testbench | PHP |
|---|---|---|
| 12 | 10 | 8.2, 8.3, 8.4, 8.5 |
| 13 | 11 | 8.3, 8.4, 8.5 |

Each pair runs twice: `prefer-lowest` and `prefer-stable`. PHPStan is skipped on
`prefer-lowest`, where the PHPStan release installed is older than the config syntax.

Adding a Laravel version means a row in the `include` list for its Testbench version, the
`exclude` rows for the PHP versions it does not support, and the constraints in
`composer.json` — and an ADR, since it changes what the package supports.

### Security advisories decide the minimums

Composer 2.9 and newer refuses to install a release that has a published security advisory.
The Laravel minimums in `composer.json` are therefore the first releases with no advisory
against them, so that `prefer-lowest` resolves
([ADR-0007](adr/ADR-0007-support-laravel-12-and-13-on-php-8-2.md)). When a new advisory covers
the current minimum, the `prefer-lowest` jobs fail at install, not in a test: raise the minimum
to the first unaffected release. Check with
`https://packagist.org/api/security-advisories/?packages[]=laravel/framework`.

### Because CI commits

`php-cs-fixer.yml` and `update-changelog.yml` push commits. After pushing a branch, pull before
adding to it. Never write `CHANGELOG.md` by hand: the release workflow owns it.

## Dependencies

Dependabot opens weekly pull requests for Composer packages and GitHub Actions, labelled
`dependencies`. Minor and patch updates merge on their own once the checks pass; a major
update waits for a person.

A new dependency, runtime or dev, and any change to a constraint in `composer.json`, needs an
ADR ([`AGENTS.md` §2](../../AGENTS.md#2-the-adr-gate--non-negotiable)).

## What ships

`.gitattributes` marks what Composer leaves out of the archive a consumer downloads: `.github`,
`tests`, `docs`, `sample`, `AGENTS.md`, `CLAUDE.md` and the tooling config. A consumer gets
`src/`, `config/`, `composer.json`, `README.md`, `CHANGELOG.md` and `LICENSE.md` — and, as it
stands, the `composer` and `php` wrapper scripts, which are not marked.
