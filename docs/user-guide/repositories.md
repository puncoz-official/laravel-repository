# Repositories

Every method below is on `JoBins\LaravelRepository\LaravelRepository` and declared by
`JoBins\LaravelRepository\Contracts\RepositoryInterface`. Signatures, return types and
exceptions are listed together in the [API reference](api-reference.md).

The examples use a `posts` table with three rows:

| id | title | status | views |
|---|---|---|---|
| 1 | first | published | 10 |
| 2 | second | draft | 20 |
| 3 | third | published | 30 |

## Reading

```php
$posts->all();                                   // Collection: first, second, third
$posts->all(['id', 'title']);                    // only those columns

$posts->paginate();                              // LengthAwarePaginator, 10 per page by default
$posts->paginate(2);                             // 2 per page

$posts->find(1);                                 // Post "first"
$posts->find(99);                                // throws ModelNotFoundException

$posts->findByField('status', 'draft');          // Post "second" — the first match
$posts->findByField('status', 'archived');       // throws ModelNotFoundException

$posts->getByField('status', 'published');       // Collection: first, third
$posts->getWhere(['status' => 'published']);     // Collection: first, third
$posts->getWhereIn('id', [1, 3]);                // Collection: first, third
$posts->getWhereNotIn('id', [1, 3]);             // Collection: second
$posts->getWhereBetween('views', [15, 30]);      // Collection: second, third
```

Every read method takes the columns to select as its last argument; the default is `['*']`.

`getWhere()` passes its array straight to Eloquent's `where()`, so both forms work:

```php
$posts->getWhere(['status' => 'published', 'views' => 30]);
$posts->getWhere([['views', '>', 15], ['status', '=', 'published']]);
```

The default page size is `repository.pagination.limit` ([Configuration](configuration.md)). The
current page comes from the request's `page` parameter, as with any Laravel paginator.

## Writing

```php
$post = $posts->create(['title' => 'fourth']);              // inserts, returns the Post

$post = $posts->update(['title' => 'renamed'], 1);          // returns the updated Post
$posts->update(['title' => 'x'], 99);                       // throws ModelNotFoundException

$post = $posts->updateOrCreate(['title' => 'fifth'], ['views' => 5]);

$posts->delete(1);                                          // returns nothing
$posts->deleteWhere(['status' => 'draft']);
$posts->deleteWhereIn('id', [2, 3]);
$posts->deleteWhereNotIn('id', [2, 3]);
```

- `update()` takes the **data first and the id second**.
- `create()` and `update()` use Eloquent's mass assignment, so the model's `$fillable` or
  `$guarded` decides which attributes are written.
- `create()`, `update()`, `updateOrCreate()` and `delete()` go through the model, so model
  events fire. `deleteWhere()`, `deleteWhereIn()` and `deleteWhereNotIn()` run one `DELETE`
  query: no model is loaded and **no model event fires**.
- On a model that uses `SoftDeletes`, every delete method soft-deletes.
- `delete()` on an id that does not exist raises a PHP `Error` — see
  [Limitations](limitations.md#delete-on-a-missing-id-is-an-error).

## Shaping the next call

These three return the repository, so they chain, and they apply to **the next call only**.

```php
$posts->orderBy('views', 'desc')->all();          // third, second, first
$posts->all();                                    // first, second, third again

$posts->with('comments')->find(1);                // eager loads the relation
$posts->with(['comments', 'author'])->all();

$posts->scopeQuery(fn (Builder $query) => $query->where('views', '>', 15))->all();   // second, third
$posts->all();                                                                        // all three
```

`scopeQuery()` takes a closure that receives the Eloquent builder and returns a builder. Use it
for anything the built-in methods do not cover — `whereHas`, `withCount`, `join`, a local
scope. The repository holds **one** scope query: calling `scopeQuery()` again replaces the
earlier one.

The closure may also return a relation, which reads through it:

```php
$comments->scopeQuery(fn () => $post->comments())->all();   // only that post's comments
```

## Soft deletes

For a model that uses `SoftDeletes`:

```php
$posts->all();                    // without trashed records
$posts->withTrashed()->all();     // with them
$posts->onlyTrashed()->all();     // only them
```

Both apply to the next call only. They are built on `scopeQuery()`, so they replace a scope
query set before them — combine them inside one closure instead:

```php
$posts->scopeQuery(fn (Builder $query) => $query->onlyTrashed()->where('views', '>', 15))->all();
```

They are declared on `SoftDeletedQuerable`, not on `RepositoryInterface`. To call them through
your own contract, have it extend both:

```php
interface PostRepository extends RepositoryInterface, SoftDeletedQuerable
{
}
```

## What a call resets

A method that runs a query — any read or write above — ends by clearing part of the
repository's state.

| Set by | After the next call it is… |
|---|---|
| `orderBy()`, `with()` | **cleared** |
| `scopeQuery()`, `withTrashed()`, `onlyTrashed()` | **cleared** |
| `skipCache()` | **cleared** |
| `filter()` | kept, until `resetFilters()` or `removeFilter()` |
| `skipFilters()` | kept, until `skipFilters(false)` |
| `setTransformer()` | kept, until `resetTransformer()` |
| `setIncludes()` | kept; later calls add to the list |
| `skipTransformer()` | kept, until `skipTransformer(false)` |

So a repository that a filter was added to keeps filtering every later call made on that same
instance, writes included. A repository resolved from the container is a new instance each
time, unless you bound it as a singleton.

The reset does not happen when the call throws — see
[Limitations](limitations.md#a-repository-that-threw-keeps-its-constraints).

## The escape hatch

`getBuilder()` returns the Eloquent builder with the filters and the scope query applied, for
the queries no repository method covers:

```php
$count = $posts->filter(new PublishedFilter())->getBuilder()->count();
```

It does not run a query and does not reset anything. A custom method on your repository should
go through the repository's own protected `makeQueryBuilder()` instead, which applies the
filters and scope, resets the state and transforms the result:

```php
class PostEloquentRepository extends LaravelRepository implements PostRepository
{
    public function mostViewed(int $count): Collection|array
    {
        return $this->makeQueryBuilder(
            fn () => $this->model->orderBy('views', 'desc')->limit($count)->get()
        );
    }
}
```

Inside the repository, `$this->model` is the Eloquent builder for the current call. A custom
method written this way is not cached by `CacheableRepository`; only the built-in read methods
are.
