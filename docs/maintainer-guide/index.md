# Maintainer guide

For people who change `puncoz/laravel-repository`. The rules for working here are in
[`AGENTS.md`](../../AGENTS.md); read it first. This guide holds what those rules point at.

## Start here

1. [`AGENTS.md`](../../AGENTS.md) — the working agreement: the ADR gate, what never to do,
   the package invariants.
2. [Architecture](architecture.md) — the classes and how a call flows through them.
3. [Development](development.md) — set up, run the tests, what CI checks.

## The pages

| Page | Read it when you… |
|---|---|
| [Architecture](architecture.md) | need to find where something lives, or add a class |
| [Caching internals](caching-internals.md) | touch anything under `src/Cache/` or `CacheableRepository` |
| [Development](development.md) | set up, add a test, or change tooling or CI |
| [Release](release.md) | decide whether a change is breaking, or publish a version |
| [Security](security.md) | touch a query built from arguments, the cache key, a generator, `composer.json` or a workflow |
| [Decision records](adr/index.md) | propose a change, or want to know why something is the way it is |

## The state of the package

| | |
|---|---|
| Package | `puncoz/laravel-repository` on Packagist; namespace `JoBins\LaravelRepository` |
| Repository | `github.com/puncoz-official/laravel-repository`, default branch `main` |
| Supported | PHP `^8.2`; Laravel `^12.74` and `^13.44.1`; `league/fractal` `^0.20.1` ([ADR-0007](adr/ADR-0007-support-laravel-12-and-13-on-php-8-2.md)) |
| Tests | Pest on Orchestra Testbench: `tests/Unit` and `tests/Feature` |
| Static analysis | PHPStan with Larastan at level 5, over `src/` and `config/` |
| Versions | Git tags `vMAJOR.MINOR.PATCH`; the list is in [`CHANGELOG.md`](../../CHANGELOG.md). The last tag is on the 1.x line; `main` holds the unreleased 2.0. |

## Known gaps

Behaviour that is documented for users as a limitation and is a candidate for a fix. Each fix
is a behaviour change and goes through an ADR.

| Gap | Where it shows | User-facing note |
|---|---|---|
| `makeQueryBuilder()` does not reset the builder and scope when the callable throws | `src/Traits/EloquentModelTrait.php` | [A repository that threw keeps its constraints](../user-guide/limitations.md#a-repository-that-threw-keeps-its-constraints) |
| `delete()` calls `->delete()` on the result of `find()`, which is `null` for a missing id | `src/LaravelRepository.php` | [`delete()` on a missing id is an `Error`](../user-guide/limitations.md#delete-on-a-missing-id-is-an-error) |
| The repository stubs extend `App\Repositories\Base\Repository` and `…\RepositoryInterface`, which the package does not provide | `src/Console/Commands/stubs/` | [Generators](../user-guide/generators.md#the-base-classes-are-yours-to-provide) |
| The generator config keys are not in `config/repository.php`, and `repository_path` is relative while `transformer_path` and `filter_path` are absolute | `src/Console/Commands/` | [Configuration](../user-guide/configuration.md#generator-settings) |
| The filter stub uses `ILIKE`, which is PostgreSQL-only, and is not formatted to the code style | `src/Console/Commands/stubs/filter.stub` | [Generators](../user-guide/generators.md#makefilter) |
| `LaravelRepository` has `withTrashed()` and `onlyTrashed()` but does not declare `SoftDeletedQuerable` | `src/LaravelRepository.php` | [Limitations](../user-guide/limitations.md#withtrashed-and-onlytrashed-are-not-on-repositoryinterface) |
| `CHANGELOG.md` has an `Unreleased` section below two released versions | `CHANGELOG.md` | — |
