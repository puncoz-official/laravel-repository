# Repository Caching

Query caching is **opt-in per repository**. Repositories that do not opt in never cache reads.

## Enabling Caching on a Repository

Implement `JoBins\LaravelRepository\Contracts\CacheableInterface` and use the `JoBins\LaravelRepository\Traits\CacheableRepository` trait on any repository extending `LaravelRepository`:

```php
<?php

namespace App\Repositories;

use App\Models\Post;
use JoBins\LaravelRepository\Contracts\CacheableInterface;
use JoBins\LaravelRepository\LaravelRepository;
use JoBins\LaravelRepository\Traits\CacheableRepository;

class PostRepository extends LaravelRepository implements CacheableInterface
{
    use CacheableRepository;

    // Optional: override default cache TTL (in minutes)
    protected $cacheMinutes = 90;

    // Optional: cache only these read methods (takes precedence over $cacheExcept)
    protected $cacheOnly = ['all', 'paginate'];

    // Optional: cache all read methods except these
    // protected $cacheExcept = ['find'];

    public function model(): string
    {
        return Post::class;
    }
}
```

## Per-Repository Options

| Property | Type | Behavior |
| --- | --- | --- |
| `$cacheMinutes` | `int` | Overrides `config('repository.cache.minutes')` for this repository. |
| `$cacheOnly` | `array<int, string>` | Whitelist of read methods to cache. If non-empty, takes precedence over `$cacheExcept`. |
| `$cacheExcept` | `array<int, string>` | Blacklist of read methods to exclude from caching (used when `$cacheOnly` is empty). |

When neither `$cacheOnly` nor `$cacheExcept` is set, all supported read methods are cached.

### Supported Cached Read Methods

Only read methods are cached—write methods are never cached:

- `all`
- `paginate`
- `find`
- `findByField`
- `getByField`
- `getWhere`
- `getWhereIn`
- `getWhereNotIn`
- `getWhereBetween`

## Global Configuration

Configure global cache defaults in `config/repository.php`:

```php
return [
    'pagination' => [
        'limit' => 10,
    ],

    'cache' => [
        'enabled' => true,
        'minutes' => 60,
        'store' => null,
        'prefix' => 'laravel-repository',
    ],
];
```

See the [Configuration Reference](/reference/configuration#cache) for details on each key.

## Bypassing, Flushing, and Inspecting Cache

`CacheableInterface` exposes four helper methods:

```php
// Bypass cache for the next read call
$freshPosts = $repository->skipCache()->all();

// Manually flush all cached queries for this repository's model and table
$repository->flushCache();

// Inspect the effective TTL in minutes
$minutes = $repository->getCacheMinutes();

// Compute the deterministic cache key for a method + arguments
$key = $repository->getCacheKey('all', [['id', 'title']]);

// Disable caching globally at runtime
config()->set('repository.cache.enabled', false);
```

Note that `$repository->skipCache()` persists on the repository instance until the next read or write call executes and resets it (or until you call `$repository->skipCache(false)`).

## How Cache Keys Work

`CacheKey` builds collision-free keys from the full query and presentation state:

- Repository class, model class, database connection, and table name
- Method name and normalized arguments (including `DateTimeInterface`, `BackedEnum`, `UnitEnum`, `Expression`, and nested query builders)
- Applied query clauses: columns, `distinct`, `joins`, `wheres`, `groupBy`, `having`, `orderBy`, `offset`, `limit`, `unions`, bindings, locks, aggregates, `beforeQueryCallbacks`, and applied filters / scopes / soft-delete scopes
- Eager-loaded relations (`with(...)`) including nested constraints and relation state
- Current pagination page and path (`Paginator::resolveCurrentPage()` and `Paginator::resolveCurrentPath()`)
- Active transformer state (`skipTransformer`, transformer class and serialized state, and `includes`)

## Automatic Invalidation

### Repository Writes

Calling any write method on a cacheable repository automatically invalidates cached reads for that repository's model and table:

- `create`
- `update`
- `updateOrCreate`
- `delete`
- `deleteWhere`
- `deleteWhereIn`
- `deleteWhereNotIn`

### Eloquent Model Events

`RepositoryEventServiceProvider` listens to global Eloquent model events:

- `eloquent.created: *`
- `eloquent.updated: *`
- `eloquent.deleted: *`
- `eloquent.restored: *`
- `eloquent.forceDeleted: *`

When a model or table has previously been read through a cacheable repository, writes performed outside the repository (e.g. `$post->save()`, `Post::create(...)`, `$post->delete()`) automatically invalidate its cached queries. Models and tables that have never been read through a cacheable repository are never flushed.

### Related Models & Joined Tables

Queries using eager-loaded relations (`with('comments')`, nested `with('comments.author')`) or `join(...)` clauses (as well as subqueries, unions, and raw `FROM`/`JOIN` expressions) track all involved models and tables. Updating a related model (such as a `Comment`) automatically invalidates cached `Post` queries that loaded or joined `comments`, without flushing unrelated cached queries.

### Transaction Safety (`afterCommit`)

- **Reads inside a transaction:** When the model's database connection has an active transaction (`transactionLevel() > 0`), reads automatically bypass the cache so uncommitted rows are never stored in cache.
- **Writes inside a transaction:** Cache invalidations are deferred via `$connection->afterCommit(...)`. If the transaction rolls back, the cache remains intact; once it commits, the cache is flushed cleanly.

## Tag Stores vs. Non-Tag Stores

The package automatically adapts to your configured cache driver:

- **Taggable stores (`redis`, `memcached`, `array`):** Entries are stored under per-model and per-table tags (`{prefix}:model:{ModelClass}`, `{prefix}:table:{table}`). On invalidation, version keys are bumped before flushing the tags to guard against concurrent read/write races.
- **Non-taggable stores (`file`, `database`, etc.):** Falls back to per-model and per-table version tokens embedded in every cache key (`{prefix}:v{versionSignature}:{hash}`). On invalidation, the version token is rotated so stale entries become unreachable immediately without flushing unrelated application cache keys.

## Limitations & Caveats

Keep the following trade-offs and edge cases in mind when enabling caching:

::: warning Mass Updates & Query Builder Writes
Operations that bypass Eloquent model events—such as `Model::query()->update(...)`, `Model::where(...)->delete()`, or `DB::table(...)->update(...)` / `delete()`—do **not** trigger automatic invalidation. Cached reads will remain stale until TTL expires unless you call `$repository->flushCache()` manually after those writes.
:::

- **Relations with a closure `withDefault` are not cached:** Because PHP closures cannot be deterministically serialized into a cache key, queries with a closure `withDefault` (as well as queries containing closures in arguments, PHP resources, unserializable objects, or `MorphTo` eager loads) raise an internal `UnkeyableValueException` and execute directly against the database without caching.
- **Eager-load constraint closures run an extra time:** When deriving the cache key for `with(['comments' => fn ($q) => ...])`, the constraint closure is evaluated once to inspect the resulting SQL, bindings, and relation state. That means the closure runs **once on a cache hit** and **twice on a cache miss** (once for key generation, once when Eloquent executes the query). Keep eager-load constraint closures pure and side-effect free.
- **Two cache lookups per Eloquent write:** While `repository.cache.enabled` is `true`, every Eloquent model write across the application performs two cheap cache lookups (checking whether the model class or table is tracked/versioned) before skipping untracked models. Setting `repository.cache.enabled` to `false` disables those lookups completely.
- **Cache-aside consistency windows:** As with any cache-aside architecture, a narrow check-then-put race window remains possible between the version re-check and the `put` call under extreme concurrency. Additionally, on taggable stores such as Redis, if a tracked-marker key is evicted while tagged cache entries survive, global model-event invalidation will be skipped for that model until TTL expires or `$repository->flushCache()` is called manually.
- **Reads throw if the cache store is down:** Write invalidations catch `Throwable`, log a warning (`Failed to invalidate repository cache.`), and return `false` so database writes are never blocked by a cache outage. Cached **reads**, however, do not swallow cache store exceptions—if the configured cache store is unreachable, cached read calls will throw.
