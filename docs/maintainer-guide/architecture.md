# Architecture

- **Related ADRs:** [ADR-0005](adr/ADR-0005-public-api-and-semantic-versioning.md)

> Snapshot of the package as it stands today. Edit in place; never record what changed.

## Context

The package is a library loaded into a Laravel application. It has no storage and no runtime
of its own: it builds Eloquent queries on the application's models, optionally stores results
in the application's cache store, and shapes output with Fractal. Its boundary is the set of
classes an application extends, implements or calls — the public API listed in
[`AGENTS.md` §6](../../AGENTS.md#6-package-invariants).

## Components

| Component | File | Responsibility | Depends on |
|---|---|---|---|
| `LaravelRepository` | `src/LaravelRepository.php` | The abstract base class. Declares the read, write, `orderBy` and `with` methods; each one hands a closure to `makeQueryBuilder()`. | The five traits below |
| `EloquentModelTrait` | `src/Traits/` | Holds `$model`, the Eloquent builder of the current call. `makeModel()` resolves `model()` from the container; `makeQueryBuilder()` is the one path every call takes. | Container, Eloquent |
| `FilterableTrait` | `src/Traits/` | Holds the collection of `FilterCriteria` and applies them to `$model` | `FilterCriteria` |
| `ScopeTrait` | `src/Traits/` | Holds one scope closure and applies it to `$model` | — |
| `SoftDeletedQuery` | `src/Traits/` | `withTrashed()` and `onlyTrashed()`, written as scope queries | `ScopeTrait` |
| `Presentable` | `src/Traits/` | Holds the transformer and includes; `present()` turns a model, collection or paginator into an array through a Fractal `Manager` | Fractal, `DataArraySerializer` |
| `CacheableRepository` | `src/Traits/` | Opt-in. Overrides the nine read methods to go through the cache and the seven write methods to invalidate it | `CacheKey`, `RepositoryCache` |
| `CacheKey` | `src/Cache/` | Builds a deterministic key from a builder, and lists the models and tables the query reads | Eloquent, query builder |
| `RepositoryCache` | `src/Cache/` | Talks to the cache store: tags or version tokens, `remember`, flush, tracked markers | Laravel cache manager |
| `Filterable` | `src/Filters/` | Base class for application filters: maps array keys to `<key>Filter` methods between two hooks | `FilterCriteria` |
| `DataArraySerializer` | `src/Serializer/` | The Fractal serializer: lists and items without a `data` wrapper | Fractal |
| `CustomScope`, `CustomParamBag` | `src/Fractal/` | Copies of Fractal's `Scope` and `ParamBag`, loaded in their place | Fractal |
| `LaravelRepositoryServiceProvider` | `src/` | Registers the two providers below; on boot registers the commands, publishes and merges the config, binds `bindings.repositories` | — |
| `RepositoryEventServiceProvider` | `src/Providers/` | Listens to Eloquent `created`, `updated`, `deleted`, `restored` and `forceDeleted` for every model and invalidates the cache of tracked ones | `RepositoryCache` |
| `VendorOverrideServiceProvider` | `src/Providers/` | Aliases `League\Fractal\Scope` and `League\Fractal\ParamBag` to the copies in `src/Fractal/` | Laravel `AliasLoader` |
| Generator commands | `src/Console/Commands/` | `make:repository`, `make:transformer`, `make:filter`: fill a stub from `stubs/` and write it under the application's base path | Filesystem, `config('repository.*')` |
| Contracts | `src/Contracts/` | `RepositoryInterface`, `CacheableInterface`, `FilterCriteria`, `SoftDeletedQuerable` | — |
| Exceptions | `src/Exceptions/` | `LaravelRepositoryException`; `UnkeyableValueException` extends it | — |

## Diagram

```mermaid
flowchart TB
    subgraph App[Application]
        UR[Repository subclass]
        UF[Filter classes]
        UT[Transformers]
    end

    subgraph Pkg[Package]
        LR[LaravelRepository]
        EM[EloquentModelTrait]
        FT[FilterableTrait]
        ST[ScopeTrait / SoftDeletedQuery]
        PR[Presentable]
        CR[CacheableRepository — opt-in]
        CK[CacheKey]
        RC[RepositoryCache]
        EP[RepositoryEventServiceProvider]
        DS[DataArraySerializer]
    end

    UR -->|extends| LR
    LR --- EM & FT & ST & PR
    UR -.uses.-> CR
    FT --> UF
    PR --> UT
    PR --> DS
    CR --> CK
    CR --> RC
    EP --> RC
    EM --> DB[(Database via Eloquent)]
    RC --> CS[(Cache store)]
```

Checked against `src/LaravelRepository.php`, `src/Traits/` and `src/Providers/`.

## One call, step by step

Every read and write in `LaravelRepository` is `makeQueryBuilder(fn () => …)`:

```mermaid
sequenceDiagram
    participant C as Caller
    participant R as Repository
    participant F as Filters
    participant E as Eloquent builder
    participant P as Presentable

    C->>R: orderBy('id') / with(...) / scopeQuery(...)
    Note over R: mutates $model or stores the scope
    C->>R: all()
    R->>F: applyFilters() — unless skipFilters
    F-->>R: $model with filter constraints
    R->>R: applyScope() — $model = scope($model)
    R->>E: the method's closure, e.g. $model->get($columns)
    E-->>R: result
    R->>R: resetModel() — a new query; resetScope()
    R->>P: present(result) — unless the method is not presentable
    P-->>C: models, or arrays when a transformer is active
```

Consequences worth knowing before changing this path:

- **`$model` is the per-call state.** `orderBy()` and `with()` mutate it directly, which is why
  they last one call: `resetModel()` replaces it with `newQuery()`.
- **Filters are re-applied each call** from the collection; the scope closure is cleared.
- **The reset is not in a `finally`.** If the closure throws, `$model` keeps the constraints of
  the failed call. `CacheableRepository::rememberRead()` does use `finally`. See
  [Known gaps](index.md#known-gaps).
- **`update()` and `updateOrCreate()` switch the transformer off around the lookup** so that
  they work on the model, then restore it; the returned record is transformed by
  `makeQueryBuilder()`.
- **The delete methods pass `presentable: false`** because they return nothing.
- **`$model` is typed as the `Builder` contract**, not the Eloquent class, so that a scope may
  return a relation and a subclass may redeclare the property. Tests cover both.

## Service providers

`LaravelRepositoryServiceProvider` is the one Laravel discovers (`composer.json`
`extra.laravel.providers`).

| Phase | What happens |
|---|---|
| `register()` | Registers `RepositoryEventServiceProvider` and `VendorOverrideServiceProvider` |
| `VendorOverrideServiceProvider::register()` | Adds the two Fractal aliases to the `AliasLoader` |
| `boot()` | In the console, registers the three commands. Publishes `config/repository.php`, merges it under `repository`, and binds each pair in `config('bindings.repositories')`. |
| `RepositoryEventServiceProvider::boot()` | Registers the wildcard Eloquent listeners for cache invalidation |

## The Fractal overrides

`CustomScope` and `CustomParamBag` are copies of `League\Fractal\Scope` and
`League\Fractal\ParamBag`, with typed properties and `#[ReturnTypeWillChange]`, introduced to
fix a PHP 8.1 issue in Fractal (see `CHANGELOG.md`, v1.0.1). The alias means that when anything
autoloads the Fractal class name, PHP gets the package's class instead.

This is why `phpstan.neon.dist` ignores two errors in `src/Fractal/CustomScope.php`: PHPStan
sees a `CustomScope` passed where Fractal declares a `Scope`.

Whether the installed Fractal still needs the override has not been re-checked; removing it is
a behaviour change for applications that use Fractal directly, and needs an ADR.

## Generator commands

Each command builds a namespace and a target path from its `name` argument and config, fills a
stub by plain string replacement of `{{ placeholder }}` tokens, and writes the file with
`Filesystem::put()`, which overwrites.

| Command | Path from | Stub |
|---|---|---|
| `make:repository` | `base_path(config('repository.repository_path', 'app/Repositories'))` | `repository.stub`, `repository.interface.stub` |
| `make:transformer` | `config('repository.transformer_path', base_path('app/Transformers'))` | `transformer.stub` |
| `make:filter` | `config('repository.filter_path', base_path('app/Filters'))` | `filter.stub` |

The transformer and filter commands derive the namespace by replacing `app_path()` with `App`
in the configured path, which is why that path must be absolute and inside `app/`. The
repository command derives it from the relative path with its first letter capitalised.

## Key decisions in force

- [ADR-0007](adr/ADR-0007-support-laravel-12-and-13-on-php-8-2.md) — the supported PHP and
  Laravel versions.
- [ADR-0005](adr/ADR-0005-public-api-and-semantic-versioning.md) — what the public API is,
  that `protected` members of `LaravelRepository` are part of it, and that the state a call
  leaves behind is contract.

## Constraints

- `src/` runs on PHP 8.2 and on Laravel 12 and 13.
- No mutable static state: the package runs under Octane, and PHPStan's
  `checkOctaneCompatibility` is on.
- The traits are composed into one class, so their property and method names share a
  namespace — and share it with every application subclass. A new protected name can collide
  with one an application already uses; treat adding one as an API change.
