# Caching internals

- **Related ADRs:** [ADR-0005](adr/ADR-0005-public-api-and-semantic-versioning.md),
  [ADR-0006](adr/ADR-0006-security-as-a-standing-practice.md)

> Snapshot of the package as it stands today. Edit in place; never record what changed.

What users are told is in [`user-guide/caching.md`](../user-guide/caching.md). This page is how
it works, for anyone changing `src/Cache/`, `src/Traits/CacheableRepository.php` or
`src/Providers/RepositoryEventServiceProvider.php`.

## The three parts

| Part | Role |
|---|---|
| `CacheableRepository` (trait) | Decides whether a call is cached, builds the key, and wraps the query. Overrides the write methods to invalidate. |
| `CacheKey` | Turns a builder into a deterministic string, and reports which models and tables the query reads |
| `RepositoryCache` | The only class that touches the cache store: read-through, tags, version tokens, tracked markers, flush |

`RepositoryCache` is stateless and is constructed on demand (`new RepositoryCache()`), so there
is nothing to share between requests under Octane.

## A cached read

```mermaid
sequenceDiagram
    participant C as Caller
    participant R as CacheableRepository
    participant K as CacheKey
    participant S as RepositoryCache
    participant D as Database

    C->>R: all()
    R->>R: shouldCache('all')?
    alt skipCache, cache disabled, open transaction, or excluded by $cacheOnly / $cacheExcept
        R->>D: parent::all() — the uncached path
    else cached
        R->>R: applyFilters(), applyScope(), method's own where
        R->>K: key = sha1(query description + method, args, page, transformer)
        K-->>R: key, involved models, involved tables
        R->>S: remember(models, tables, key, minutes, callback)
        alt hit
            S-->>R: stored value
        else miss
            S->>D: callback: run the query, present() it
            S->>S: store, unless a flush happened meanwhile
            S-->>R: value
        end
    end
    R->>R: finally: resetModel(), resetScope(), skipCache = false
    R-->>C: value
```

Points that are easy to break:

- **The transformed value is what is stored.** The callback is `present($query())`, so the
  transformer and includes are part of the key (`buildKeyDifferentiator()`).
- **`findByField`, `getByField` and `getWhere` apply their `where` to `$model` before the key
  is built** (the `$prepareQuery` closure), so the field and value are keyed as part of the
  query, not as arguments. `getCacheKey()` repeats that step on a clone so that it returns the
  same key without changing the repository.
- **`UnkeyableValueException` is caught in `rememberRead()`** and the query runs uncached.
- **State is reset in `finally`**, which the uncached parent path does not do.

## The key

`CacheKey::make()` concatenates one segment per part of the query: prefix, table, model, the
selected columns, `distinct`, joins, wheres, group by, having, eager loads, order by, offset,
limit, unions, bindings, deferred `beforeQuery` callbacks, and a final segment with the
compiled SQL plus the properties not covered above (lock, aggregate, union limit, offset and
orders). `CacheableRepository::buildKeyDifferentiator()` appends the method, its normalised
arguments, the current page and path for `paginate`, and the transformer state. The whole
string is hashed:

| Store | Key |
|---|---|
| Supports tags | `<prefix>:<sha1>` |
| No tags | `<prefix>:v<version signature>:<sha1>` |

The builder is cloned and its global scopes applied first, so a soft-delete scope or any other
global scope is part of the SQL that is keyed.

### Values

`normalizeValue()` gives each kind of value a stable form: an `Expression` by its SQL, a date
by its formatted value with microseconds and timezone, a backed enum by class and value, a unit
enum by class and name, a nested builder by its SQL and bindings, an array element by element.
A serialisable object is kept and serialised with the rest.

### Eager loads

For each eager load, `describeEagerLoads()` resolves the relation without constraints, **runs
the constraint closure against it**, and keys the resulting SQL, bindings and the relation's
own non-query state (which covers `withDefault` and pivot modifiers), recursing into nested
eager loads. This is what makes two closures written on the same line with different captured
values produce different keys — and why the closure runs an extra time.

### What cannot be keyed

`markUnkeyable()` flags the key and `make()` throws `UnkeyableValueException` when any segment
hit one of these:

- a `Closure` among the values, including inside relation state such as a closure `withDefault`;
- a resource, or an object that holds one anywhere in its properties;
- an object that cannot be serialised;
- an eager load whose relation cannot be resolved, or is a `MorphTo`;
- a constraint closure or a `beforeQuery` callback that throws while being described.

The rule ([`AGENTS.md` §6](../../AGENTS.md#6-package-invariants), invariant 4): a query that
cannot be keyed exactly is not cached. Never fall back to an approximate key — two different
results under one key is a data leak between callers.

## Involved models and tables

A cached entry must be invalidated by a write to anything it read.

- `getInvolvedModels()` — the repository's model, plus the related model of every eager-load
  segment that resolves (nested paths included, `MorphTo` skipped).
- `getInvolvedTables()` — the model's table, every table named in the query's `from`, joins,
  and where-subqueries (`extractTablesFromQuery()`, which is how `whereHas` and `withCount` are
  covered), with aliases stripped, plus the tables of the involved models.

## Invalidation

Two triggers, one implementation (`RepositoryCache::flushAfterCommit()` →
`flushForModel()`):

| Trigger | Where | `onlyIfTracked` |
|---|---|---|
| A repository write | `CacheableRepository::flushCacheOnWrite()`, after each of the seven write methods | `false` — always flush |
| Any Eloquent `created`, `updated`, `deleted`, `restored`, `forceDeleted` event | `RepositoryEventServiceProvider` | `true` — flush only what a cacheable repository has read |

Both return early when `repository.cache.enabled` is `false`.

### Stores with tags

- Each entry is stored under one tag per involved model (`<prefix>:model:<class>`) and per
  involved table (`<prefix>:table:<name>`).
- On the first cached read, `markTracked()` adds a marker key per model and table
  (`<prefix>:tracked:…`). The model-event listener checks the marker with `has()` — these are
  the two lookups each Eloquent write costs — so a model nobody caches is never flushed.
- A flush bumps the version key, then flushes the tag.

### Stores without tags

- Each model and table has a version key (`<prefix>:version:…`) holding a random 16-byte token,
  created with an atomic `add()` and effectively permanent.
- The version signature in an entry's key is the tokens of every involved model and table. A
  flush writes a new token, so every key built afterwards differs and the old entries are
  unreachable until they expire.
- With `onlyIfTracked`, a version key that does not exist yet means nothing has been cached
  for that model, and nothing is written.

### Why tag stores bump a version too

On a tag store, `remember()` reads the version signature before running the query and again
after. If it changed, a flush happened while the query ran, and the result is returned but not
stored. Without this, a slow read could store a pre-write result just after the write's flush.

### Transactions

- `shouldCache()` returns `false` while the model's connection has an open transaction.
- `flushAfterCommit()` registers the flush with `$connection->afterCommit()` when a transaction
  is open, and flushes immediately otherwise. A rollback discards the callback.

### Failure

`flushForModel()` catches every `Throwable`, logs a warning with the model, table and message,
and returns `false`. A cache outage must never fail a model save — the listener runs inside
every Eloquent write in the application.

## The races that remain

| Window | Effect | Bounded by |
|---|---|---|
| Between the second version check and the `put` on a tag store; between key build and store on others | An entry one write old can be stored | The next write, or the lifetime |
| A tag store evicts a tracked marker while tagged entries survive | Model-event invalidation is skipped for that model | The lifetime, or `flushCache()` |

Both are documented for users. Closing either needs locking, which is a design change and an
ADR.

## Tests

`tests/Unit/CacheKeyTest.php` covers key construction; `tests/Feature/CacheableRepositoryTest.php`
covers behaviour on the `array` (tags) and `file` (no tags) stores, including the leak cases:
closures reading ambient state, `withDefault`, eager-load constraints, the version re-check and
a store that throws. A change to this area adds its case to both stores.
