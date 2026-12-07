# Filters & Scopes

`laravel-repository` provides two complementary mechanisms for composing query logic: reusable **Filter Criteria** classes and ad-hoc **Query Scopes**.

## Filter Criteria

### Creating a Filter with `Filterable`

The easiest way to build a filter is to extend `JoBins\LaravelRepository\Filters\Filterable` (which implements `JoBins\LaravelRepository\Contracts\FilterCriteria`).

Pass an associative array of query parameters (such as `$request->all()`) to the filter's constructor. Each key is converted to `camelCase` with a `Filter` suffix and dispatched to the matching method on your class:

- `search` → `searchFilter(Builder $query, mixed $value): Builder`
- `status` → `statusFilter(Builder $query, mixed $value): Builder`
- `created_at` → `createdAtFilter(Builder $query, mixed $value): Builder`

```php
<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use JoBins\LaravelRepository\Filters\Filterable;

class UserListFilter extends Filterable
{
    public function preHook(Builder $query, array $filters): Builder
    {
        return $query;
    }

    public function searchFilter(Builder $query, ?string $search): Builder
    {
        if (! $search) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($search) {
            $query->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
        });
    }

    public function statusFilter(Builder $query, ?string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function createdAtFilter(Builder $query, ?string $date): Builder
    {
        return $query->whereDate('created_at', $date);
    }

    public function postHook(Builder $query, array $filters): Builder
    {
        return $query;
    }
}
```

### Filter Lifecycle

When `Filterable::apply(Builder $query)` runs, it executes in this order:

1. `preHook(Builder $query, array $filters): Builder` — optional hook before filter methods
2. Matching `*Filter(Builder $query, mixed $value): Builder` methods — in the order keys appear in `$filters`
3. `postHook(Builder $query, array $filters): Builder` — optional hook after filter methods

Keys in `$filters` that do not have a matching `*Filter` method are ignored.

### Implementing `FilterCriteria` Directly

For single-purpose criteria without parameter mapping, implement `JoBins\LaravelRepository\Contracts\FilterCriteria` directly:

```php
<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use JoBins\LaravelRepository\Contracts\FilterCriteria;

class PublishedFilter implements FilterCriteria
{
    public function apply(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }
}
```

### Applying and Managing Filters

```php
$users = $repository
    ->filter(new UserListFilter($request->all()))
    ->filter(new ActiveAccountFilter())
    ->paginate(20);
```

All filter management methods on `RepositoryInterface`:

| Method | Description |
| --- | --- |
| `filter(FilterCriteria $filter): self` | Push a filter onto the repository's filter stack. |
| `removeFilter(string $filter): self` | Remove all filters matching the given class name (e.g. `PublishedFilter::class`). |
| `getFilters(): Collection` | Return the `Collection<FilterCriteria>` currently registered. |
| `skipFilters(bool $status = true): self` | Temporarily skip applying filters (call `skipFilters(false)` to re-enable). |
| `resetFilters(): self` | Clear all registered filters from the repository. |

```php
// Remove a single filter by class name
$repository->removeFilter(PublishedFilter::class);

// Temporarily bypass all filters
$allUsers = $repository->skipFilters()->all();

// Re-enable filters
$repository->skipFilters(false);

// Clear all filters
$repository->resetFilters();
```

## Query Scopes

For one-off query modifications without creating a filter class, use `scopeQuery(Closure $scopeQuery)`:

```php
$recentPosts = $repository
    ->scopeQuery(fn ($query) => $query->where('published_at', '>=', now()->subDays(7)))
    ->all();
```

### Scope Behavior

- `scopeQuery` receives the current Eloquent query builder and must return the modified builder.
- Only one `scopeQuery` closure is stored at a time; calling `scopeQuery()` again replaces the previous closure.
- The scope is **automatically reset** after the query executes.
- Filters run before the scope (`applyFilters()` → `applyScope()`).
