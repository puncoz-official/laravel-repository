# Limitations

Behaviour that surprises people, each with what to do about it. Everything here describes the
package as it stands.

## A repository that threw keeps its constraints

A repository clears its query after each call. When the call throws, a repository **without**
`CacheableRepository` skips that step, and the failed call's constraints carry into the next
call on the same instance:

```php
try {
    $posts->find(99);              // throws ModelNotFoundException
} catch (ModelNotFoundException) {
    //
}

$posts->all();                     // empty: still constrained to id 99
$posts->all();                     // correct again
```

The same holds for `findByField`, `update` on a missing id, and any call whose query fails.

**What to do.** Do not reuse the instance after catching its exception: resolve a new one with
`app(PostRepository::class)`. Letting the exception end the request, as a 404 does, is safe.
When a missing record is expected, ask without throwing:

```php
$post = $posts->getByField('id', $id)->first();   // null when missing
```

A repository that uses `CacheableRepository` resets itself when a read it is caching throws. A
read that bypasses the cache — after `skipCache()`, inside a transaction, or left out by
`$cacheOnly` or `$cacheExcept` — behaves as above.

## `delete()` on a missing id is an `Error`

`delete($id)` looks the record up and calls `delete()` on the result. When there is no such
record this raises a PHP `Error` — `Call to a member function delete() on null` — not a
`ModelNotFoundException`, and it also leaves the repository in the state described above.

**What to do.** Use `deleteWhere(['id' => $id])` when the record may be missing: it deletes
nothing and raises nothing. It runs a single query, so no model event fires.

## Filters and scopes apply to writes

`update`, `delete` and the `deleteWhere…` methods run through the same query as the reads. A
filter on the repository, or a scope query set for the call, narrows which records they find.

```php
$posts->filter(new PublishedFilter())->update(['title' => 'x'], $draftId);   // ModelNotFoundException
```

**What to do.** Call `resetFilters()` or `skipFilters()` before a write that must reach every
record — or use this on purpose, to make a write respect a tenant or ownership filter.

## Filters and the transformer outlive the call

`filter()`, `setTransformer()`, `setIncludes()`, `skipTransformer()` and `skipFilters()` stay
on the repository instance. A repository bound as a singleton, or held by a long-lived object
such as a queue worker's service, keeps them between unrelated uses.

**What to do.** Keep the default non-singleton binding, and resolve a repository where it is
used. `setIncludes()` only ever adds; a new instance is the way to drop an include.

## One scope query at a time

`scopeQuery()`, `withTrashed()` and `onlyTrashed()` share one slot; the last one called wins.

```php
$posts->scopeQuery($recent)->onlyTrashed()->all();   // only "onlyTrashed" applies
```

**What to do.** Put both in one closure: `fn ($query) => $query->onlyTrashed()->where(…)`.

## `withTrashed()` and `onlyTrashed()` are not on `RepositoryInterface`

They are on `SoftDeletedQuerable`. Code that type-hints a contract extending only
`RepositoryInterface` cannot call them. Have your contract extend both interfaces. Calling them
on a repository whose model does not use `SoftDeletes` fails when the query runs.

## Bulk deletes fire no model events

`deleteWhere`, `deleteWhereIn` and `deleteWhereNotIn` run one query. Observers and `deleting` /
`deleted` listeners do not run. A cacheable repository still flushes its own model's cache.

## A transformed page mixes items and `meta`

`paginate()` with a transformer returns one array holding the items under numeric keys and the
pagination under `meta`. Encoded as JSON it is an object, not a list. Split it with
`Arr::except($page, 'meta')` and `$page['meta']`.

## Column and direction names are not checked

`orderBy($column, $direction)`, `findByField($field, …)`, `getWhereIn($field, …)` and the like
pass the names to Eloquent as given. Values are bound safely; **names are not escaped against
misuse**. Never pass a column or direction name taken from a request without checking it
against a list you wrote.

## Generators

- The generated repository extends `App\Repositories\Base\Repository` and its interface
  extends `App\Repositories\Base\RepositoryInterface`, which you must create
  ([Generators](generators.md#the-base-classes-are-yours-to-provide)).
- A generator overwrites an existing file without asking.
- The generated filter uses `ILIKE`, which only PostgreSQL has.
- `repository_path` is relative to the base path, while `transformer_path` and `filter_path`
  are absolute and must be inside `app/`.

## Caching

Covered in full in [Caching](caching.md):

- mass updates and deletes made outside the repository do not flush the cache;
- custom repository methods are not cached;
- some queries cannot be keyed and run uncached;
- eager-load constraint closures run an extra time;
- on a store without tags, flushed entries wait for their lifetime to be removed;
- two narrow staleness windows remain under concurrency.

## Fractal classes are replaced globally

The package aliases `League\Fractal\Scope` and `League\Fractal\ParamBag` to its own copies for
the whole application. If your application uses Fractal directly, it uses these copies too,
and another package that aliases the same two classes conflicts with this one.
