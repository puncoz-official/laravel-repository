# API reference

Every public class and method of `puncoz/laravel-repository`. The namespace root is
`JoBins\LaravelRepository`.

**Return types.** A method typed `Model|array`, `Collection|array` or `AbstractPaginator|array`
returns the array form when a transformer is set and not skipped, and the Eloquent form
otherwise ([Transformers](transformers.md#the-shape-of-the-output)).

**Lasts.** "Next call" means the setting is cleared by the next method that runs a query.
"Until reset" means it stays on the repository instance
([what a call resets](repositories.md#what-a-call-resets)).

## `LaravelRepository`

`abstract class LaravelRepository implements Contracts\RepositoryInterface`

Extend it and implement `model()`.

| Member | |
|---|---|
| `abstract public function model(): string` | The class name of the Eloquent model |
| `public function __construct(protected Application $app)` | Resolved by the container. Throws `LaravelRepositoryException` if `model()` cannot be resolved or is not an Eloquent model. |

### Reading

| Method | Returns | Throws |
|---|---|---|
| `all(array $columns = ['*'])` | `Collection\|array` — every record | |
| `paginate(?int $limit = null, array $columns = ['*'])` | `AbstractPaginator\|array` — one page; `null` uses `repository.pagination.limit` | |
| `find(int\|string $modelId, array $columns = ['*'])` | `Model\|array` | `ModelNotFoundException` |
| `findByField(string $field, mixed $value, array $columns = ['*'])` | `Model\|array` — the first match | `ModelNotFoundException` |
| `getByField(string $field, mixed $value, array $columns = ['*'])` | `Collection\|array` | |
| `getWhere(array $conditions, array $columns = ['*'])` | `Collection\|array` — `$conditions` goes to Eloquent's `where()` | |
| `getWhereIn(string $field, array $values, array $columns = ['*'])` | `Collection\|array` | |
| `getWhereNotIn(string $field, array $values, array $columns = ['*'])` | `Collection\|array` | |
| `getWhereBetween(string $field, array $values, array $columns = ['*'])` | `Collection\|array` — `$values` is `[from, to]` | |

### Writing

| Method | Returns | Throws |
|---|---|---|
| `create(array $data)` | `Model\|array` — the new record | |
| `update(array $data, int\|string $modelId)` | `Model\|array` — the updated record | `ModelNotFoundException` |
| `updateOrCreate(array $queries, array $values = [])` | `Model\|array` | |
| `delete(int\|string $modelId)` | `void` | PHP `Error` if the id does not exist ([limitation](limitations.md#delete-on-a-missing-id-is-an-error)) |
| `deleteWhere(array $where)` | `void` | |
| `deleteWhereIn(string $column, array $values)` | `void` | |
| `deleteWhereNotIn(string $column, array $values)` | `void` | |

### Query shaping

| Method | Returns | Lasts |
|---|---|---|
| `orderBy(string $column, string $direction = 'asc')` | `self` | Next call |
| `with(string\|array $relations)` | `self` | Next call |
| `scopeQuery(Closure $scopeQuery)` | `self` — the closure receives the builder and returns a builder or a relation; replaces an earlier scope query | Next call |
| `withTrashed()` | `self` — sets the scope query | Next call |
| `onlyTrashed()` | `self` — sets the scope query | Next call |
| `getBuilder()` | `Illuminate\Contracts\Database\Eloquent\Builder` — with filters and scope applied; runs nothing, resets nothing | |

`withTrashed()` and `onlyTrashed()` are declared by `Contracts\SoftDeletedQuerable`; the rest
by `Contracts\RepositoryInterface`.

### Filters

| Method | Returns | Lasts |
|---|---|---|
| `filter(FilterCriteria $filter)` | `self` — adds a filter | Until reset |
| `removeFilter(string $filter)` | `self` — removes filters of exactly that class | |
| `resetFilters()` | `self` — removes all filters | |
| `skipFilters(bool $status = true)` | `self` — stops or resumes applying filters | Until reset |
| `getFilters()` | `Collection<FilterCriteria>` | |

### Transformers

| Method | Returns | Lasts |
|---|---|---|
| `setTransformer(TransformerAbstract\|string $transformer)` | `self` — a class name is resolved from the container | Until reset |
| `resetTransformer()` | `self` — removes the transformer | |
| `skipTransformer(bool $skip = true)` | `self` | Until reset |
| `setIncludes(array\|string $includes)` | `self` — adds to the list of includes | Until the instance is discarded |
| `present(Collection\|AbstractPaginator\|Model $data)` | `Collection\|AbstractPaginator\|Model\|array` — transforms `$data`, or returns it unchanged without an active transformer | |

### Protected members

For custom methods in a subclass. They are part of the public API.

| Member | |
|---|---|
| `protected Builder $model` | The Eloquent builder for the current call. Rebuilt after each call. |
| `protected Application $app` | The application container |
| `makeQueryBuilder(Closure $callable, bool $presentable = true)` | Applies filters and scope, runs `$callable`, resets the builder and scope, and transforms the result unless `$presentable` is `false` |
| `applyFilters(): self` · `applyScope(): self` | Apply the filters or the scope query to `$model` |
| `resetModel(): void` · `resetScope(): self` | Rebuild the builder; clear the scope query |
| `makeModel(): void` | Resolve `model()` and build a new query. Throws `LaravelRepositoryException`. |
| `$filters`, `$skipFilters`, `$scopeQuery`, `$transformer`, `$includes`, `$skipTransformer`, `$fractal` | The state behind the methods above |
| `initializeFractal()`, `parseIncludes()`, `setupSerializer()`, `getResource()`, `transformCollection()`, `transformPaginator()`, `transformItem()` | The steps of `present()`. Override `setupSerializer()` to use another Fractal serializer. |

## `Traits\CacheableRepository` and `Contracts\CacheableInterface`

Use the trait in a subclass of `LaravelRepository` and implement the interface
([Caching](caching.md)). The trait overrides the nine read methods to cache them and the seven
write methods to flush the cache; their signatures are unchanged.

| Method | Returns | |
|---|---|---|
| `skipCache(bool $status = true)` | `self` | Bypass the cache for the next call |
| `flushCache()` | `bool` | Invalidate every cached read of this repository's model and table. `false` if the store could not be reached. |
| `getCacheMinutes()` | `int` | `$cacheMinutes` if set, otherwise `repository.cache.minutes` |
| `getCacheKey(string $method, array $args = [])` | `string` | The key a call would use with the current filters and scope |

| Optional property | Type | |
|---|---|---|
| `$cacheMinutes` | `int` | Lifetime in minutes |
| `$cacheOnly` | `string[]` | Cache only these read methods; wins over `$cacheExcept` |
| `$cacheExcept` | `string[]` | Cache every read method except these |

## `Contracts\FilterCriteria`

```php
public function apply(Illuminate\Database\Eloquent\Builder $query): Builder;
```

Anything passed to `filter()` implements it.

## `Filters\Filterable`

`class Filterable implements FilterCriteria` — extend it ([Filters](filters.md)).

| Member | |
|---|---|
| `__construct(protected array $filters = [])` | The values, keyed by filter name |
| `apply(Builder $query): Builder` | Runs `preHook`, then `<camelCaseKey>Filter($query, $value)` for each key that has such a method, in array order, then `postHook` |
| `preHook(Builder $query, array $filters): Builder` | Override. Returns `$query` by default. |
| `postHook(Builder $query, array $filters): Builder` | Override. Returns `$query` by default. |

## `Serializer\DataArraySerializer`

The Fractal serializer `present()` uses. A collection is a plain list unless the resource has a
resource key, in which case it is `[key => list]`; an item is its array; a null resource is
`[]`.

## Exceptions

| Class | Thrown when |
|---|---|
| `Exceptions\LaravelRepositoryException` | `model()` cannot be resolved, or is not an Eloquent model |
| `Exceptions\UnkeyableValueException` (extends the above) | A cache key cannot be built. Caught inside the package: the read runs uncached. It reaches your code only from `getCacheKey()`. |
| `Illuminate\Database\Eloquent\ModelNotFoundException` | `find`, `findByField` or `update` matches nothing |

## Commands

| Signature | |
|---|---|
| `make:repository {name} {--model=}` | [Generators](generators.md#makerepository) |
| `make:transformer {name}` | [Generators](generators.md#maketransformer) |
| `make:filter {name}` | [Generators](generators.md#makefilter) |

## Config keys

`repository.pagination.limit`, `repository.cache.{enabled,minutes,store,prefix}`,
`repository.{repository_path,repository_suffix,interface_suffix,interface_subfolder,transformer_path,filter_path}`
and `bindings.repositories` — see [Configuration](configuration.md).

## Internal classes

`Cache\CacheKey`, `Cache\RepositoryCache`, `Fractal\CustomScope`, `Fractal\CustomParamBag` and
the classes under `Providers\` and `Console\` are implementation. They can change in any
release; do not extend or call them.
