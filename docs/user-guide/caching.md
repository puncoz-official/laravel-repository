# Caching

A repository can cache its reads. It is off unless a repository opts in, and a repository that
does not opt in never touches the cache.

## Opt in

Implement `CacheableInterface` and use the `CacheableRepository` trait:

```php
namespace App\Repositories;

use App\Models\Post;
use JoBins\LaravelRepository\Contracts\CacheableInterface;
use JoBins\LaravelRepository\LaravelRepository;
use JoBins\LaravelRepository\Traits\CacheableRepository;

class PostEloquentRepository extends LaravelRepository implements PostRepository, CacheableInterface
{
    use CacheableRepository;

    public function model(): string
    {
        return Post::class;
    }
}
```

```php
$posts->all();   // runs the query, stores the result
$posts->all();   // no query
```

## What is cached

The nine read methods: `all`, `paginate`, `find`, `findByField`, `getByField`, `getWhere`,
`getWhereIn`, `getWhereNotIn`, `getWhereBetween`. Write methods are never cached, and neither
are methods you add to the repository yourself.

What is stored is the value the method returns — models, or arrays when a transformer is set.
A call that throws, such as `find()` on a missing id, stores nothing.

### Per-repository settings

Three optional properties on the repository:

```php
protected $cacheMinutes = 90;                 // lifetime; default is repository.cache.minutes (60)
protected $cacheOnly = ['all', 'paginate'];   // cache only these read methods
protected $cacheExcept = ['find'];            // cache every read method except these
```

If `$cacheOnly` is not empty it wins and `$cacheExcept` is ignored.

### One key per distinct result

Two calls share a cache entry only when everything that shapes the result is the same: the
repository class, the model, the method and its arguments, the filters, the scope query, every
`where`, `orderBy`, `join` and eager load, the soft-delete scope, the page number and path for
`paginate`, and the transformer with its includes. Different arguments never collide.

Closures are keyed by the SQL they produce, not by where they are written, so a scope or a
constraint that reads the current user produces a different key for each user.

**Keep eager-load constraint closures free of side effects.** The closure passed to
`with(['comments' => fn ($query) => …])` is run once more to work out the key — once on a cache
hit, twice on a miss.

### Queries that are not cached

A query is run directly, uncached, when a key cannot be derived from it reliably:

- a value in the query that cannot be serialised, such as a resource handle or an object that
  holds one;
- an eager-loaded `morphTo` relation;
- an eager-loaded relation that carries a closure of its own, such as
  `withDefault(fn () => …)`;
- an eager-load constraint whose SQL cannot be derived.

The result is still correct; it is just not cached.

## When the cache is flushed

A cached read is invalidated when its model changes:

- **Through the repository** — `create`, `update`, `updateOrCreate`, `delete`, `deleteWhere`,
  `deleteWhereIn`, `deleteWhereNotIn`.
- **Outside the repository** — any Eloquent `created`, `updated`, `deleted`, `restored` or
  `forceDeleted` event on a model that a cacheable repository has read. `Post::create([...])`
  in a job flushes the `PostRepository` cache.
- **Through a related model** — a query that eager loads `comments`, joins another table, or
  uses `whereHas` or `withCount` is also flushed when that related model or table changes.

A flush covers every cached read of that model, in every repository that reads it. It does not
touch other models.

### What does not flush it

**Mass writes that fire no model event**:

```php
Post::where('status', 'draft')->update(['status' => 'published']);
Post::where('views', 0)->delete();
DB::table('posts')->update([...]);
```

Cached reads stay as they were until they expire. Flush by hand after such a write:

```php
$posts->flushCache();
```

`flushCache()` flushes that repository's model and table. To flush a related model's entries,
call it on that model's repository.

## Skipping the cache

```php
$posts->skipCache()->all();    // this call goes to the database and stores nothing
$posts->all();                 // cached again
```

`skipCache()` lasts for one call.

## Transactions

- A read made **inside an open transaction** bypasses the cache, so uncommitted rows are never
  stored.
- A write made inside a transaction flushes the cache **after the commit**. If the transaction
  rolls back, nothing is flushed.

## Cache stores

Set the store with `repository.cache.store`; `null` uses the application's default store.

| Store | How a flush works |
|---|---|
| Supports tags — `redis`, `memcached`, `array` | Entries are tagged by model and table, and the tag is flushed |
| No tags — `file`, `database`, `dynamodb` | Each model and table has a version token in the key; a flush changes the token, and the old entries expire on their own |

On a store without tags, flushed entries are not deleted — they become unreachable and are
removed when their lifetime ends. Keep `cache.minutes` moderate on such a store.

If the cache store is down, reads and writes still work: an invalidation that fails is logged
as a warning (`Failed to invalidate repository cache.`) and the write goes through.

## Turning it off

```php
// config/repository.php
'cache' => ['enabled' => false],
```

With `enabled` set to `false`, cacheable repositories read from the database every time and the
package makes no cache call at all. While it is `true`, each Eloquent write in the application
costs two small cache lookups, used to decide whether anything needs flushing.

## Consistency

This is a cache-aside design, and two narrow windows remain:

- Under heavy concurrency, a read that finishes just as a write commits can store a result that
  is one write old. It lasts until the next write or the lifetime, whichever comes first.
- On a store with tags, if the store evicts the small marker that records "this model has been
  cached" while its entries survive, writes made outside the repository stop flushing that
  model until the entries expire. `flushCache()` clears it.

Cache what can be a little stale for a short time, and keep `cache.minutes` at a value you
would accept as the worst case.

## Seeing the key

`getCacheKey(string $method, array $args = [])` returns the key a call would use with the
repository's current filters and scope, without running anything:

```php
$posts->filter(new PublishedFilter())->getCacheKey('all', [['*']]);
// "laravel-repository:6f1e…"
```

Every key, tag and version token starts with `repository.cache.prefix`.
