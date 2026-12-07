# CRUD & Querying

Every repository extending `JoBins\LaravelRepository\LaravelRepository` implements `JoBins\LaravelRepository\Contracts\RepositoryInterface` and provides a consistent set of read, write, pagination, ordering, eager-loading, and soft-delete methods.

## Reading Records

### `all`

Retrieve all matching records:

```php
$posts = $repository->all();
$posts = $repository->all(['id', 'title']);
```

Signature: `all(array $columns = ['*']): Collection|array`

### `find`

Find a single record by its primary key. Uses `findOrFail` under the hood and throws `Illuminate\Database\Eloquent\ModelNotFoundException` if not found:

```php
$post = $repository->find(1);
$post = $repository->find(1, ['id', 'title']);
```

Signature: `find(int|string $modelId, array $columns = ['*']): Model|array`

### `findByField`

Find the first record matching a column value. Uses `firstOrFail` and throws `ModelNotFoundException` if no record matches:

```php
$post = $repository->findByField('slug', 'hello-world');
$post = $repository->findByField('slug', 'hello-world', ['id', 'title']);
```

Signature: `findByField(string $field, mixed $value, array $columns = ['*']): Model|array`

### `getByField`

Retrieve all records matching a single column value:

```php
$posts = $repository->getByField('status', 'published');
```

Signature: `getByField(string $field, mixed $value, array $columns = ['*']): Collection|array`

### `getWhere`

Retrieve all records matching an array of `where` conditions:

```php
$posts = $repository->getWhere([
    ['status', '=', 'published'],
    ['views', '>=', 100],
]);

// Key-value equality conditions are also supported by Eloquent's where()
$posts = $repository->getWhere(['status' => 'published', 'featured' => true]);
```

Signature: `getWhere(array $conditions, array $columns = ['*']): Collection|array`

### `getWhereIn` / `getWhereNotIn`

Retrieve records where a column is (or is not) in a list of values:

```php
$posts = $repository->getWhereIn('status', ['published', 'featured']);
$posts = $repository->getWhereNotIn('status', ['draft', 'archived']);
```

Signatures:
- `getWhereIn(string $field, array $values, array $columns = ['*']): Collection|array`
- `getWhereNotIn(string $field, array $values, array $columns = ['*']): Collection|array`

### `getWhereBetween`

Retrieve records where a column falls between two values:

```php
$posts = $repository->getWhereBetween('views', [100, 500]);
```

Signature: `getWhereBetween(string $field, array $values, array $columns = ['*']): Collection|array`

## Pagination

### `paginate`

Paginate matching records. When `$limit` is `null`, the default comes from `config('repository.pagination.limit')` (default `10`):

```php
$page = $repository->paginate();
$page = $repository->paginate(25, ['id', 'title']);
```

Signature: `paginate(?int $limit = null, array $columns = ['*']): AbstractPaginator|array`

## Ordering & Eager Loading

### `orderBy`

Chain `orderBy()` before any read method:

```php
$posts = $repository
    ->orderBy('created_at', 'desc')
    ->all();
```

Signature: `orderBy(string $column, string $direction = 'asc'): self`

### `with`

Eager load Eloquent relationships (accepts a string or an array, including constraint closures):

```php
$posts = $repository->with('comments')->all();

$posts = $repository->with([
    'comments' => fn ($query) => $query->where('approved', true),
    'author',
])->paginate(15);
```

Signature: `with(string|array $relations): self`

## Writing Records

### `create`

Create and return a new model record:

```php
$post = $repository->create([
    'title' => 'Hello World',
    'status' => 'published',
]);
```

Signature: `create(array $data): Model|array`

### `update`

Find a record by ID (`findOrFail`), update it with `$data`, and return the updated model:

```php
$post = $repository->update([
    'title' => 'Updated Title',
], $postId);
```

Signature: `update(array $data, int|string $modelId): Model|array`

### `updateOrCreate`

Update an existing record matching `$queries`, or create one with `$queries` + `$values`:

```php
$post = $repository->updateOrCreate(
    ['slug' => 'hello-world'],
    ['title' => 'Hello World', 'status' => 'published']
);
```

Signature: `updateOrCreate(array $queries, array $values = []): Model|array`

### `delete`

Delete a record by primary key:

```php
$repository->delete($postId);
```

Signature: `delete(int|string $modelId): void`

### `deleteWhere`, `deleteWhereIn`, `deleteWhereNotIn`

Delete records matching conditions:

```php
$repository->deleteWhere(['status' => 'archived']);
$repository->deleteWhereIn('id', [1, 2, 3]);
$repository->deleteWhereNotIn('status', ['published', 'featured']);
```

Signatures:
- `deleteWhere(array $where): void`
- `deleteWhereIn(string $column, array $values): void`
- `deleteWhereNotIn(string $column, array $values): void`

## Soft Deletes

`LaravelRepository` includes the `SoftDeletedQuery` trait (matching `JoBins\LaravelRepository\Contracts\SoftDeletedQuerable`). When your model uses Laravel's `SoftDeletes` trait, you can include or isolate trashed records:

```php
// Include soft-deleted records
$allPosts = $repository->withTrashed()->all();

// Only soft-deleted records
$trashedPosts = $repository->onlyTrashed()->all();
```

Both methods delegate to `scopeQuery()` under the hood, so they automatically reset after the query executes.

## Accessing the Underlying Query Builder

### `getBuilder`

If you need direct access to the Eloquent builder with all registered filters and scopes applied:

```php
$builder = $repository
    ->filter(new PublishedFilter())
    ->getBuilder();

$count = $builder->count();
```

Signature: `getBuilder(): Illuminate\Contracts\Database\Eloquent\Builder`

::: warning State Reset
Unlike read and write methods, `getBuilder()` does **not** reset the underlying model builder or `scopeQuery()` after returning. If you reuse the repository instance afterward, keep in mind that any applied filters, scopes, `orderBy`, or `with` calls remain on the builder until the next repository read/write resets it.
:::

## Query State Lifecycle

Understanding what resets after each repository call helps avoid surprises when reusing a repository instance:

- **Reset automatically after each query:** the underlying query builder (`orderBy`, `with`, etc.) and any `scopeQuery()` / `onlyTrashed()` / `withTrashed()` callback.
- **Persist across calls until explicitly changed or reset:** registered filters (`resetFilters()` / `removeFilter()` / `skipFilters()`) and active transformer / includes (`resetTransformer()` / `skipTransformer()`).
