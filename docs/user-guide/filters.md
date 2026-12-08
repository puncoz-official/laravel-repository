# Filters

A filter is an object that adds constraints to the repository's query. The repository applies
every filter it holds before each call, and keeps them until they are reset.

## A filter class

Extend `Filterable` and write one method per input key. The method is named after the key in
camelCase with a `Filter` suffix:

| Key in the array | Method called |
|---|---|
| `title` | `titleFilter()` |
| `min_views` | `minViewsFilter()` |
| `created_at` | `createdAtFilter()` |

```php
namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use JoBins\LaravelRepository\Filters\Filterable;

class PostFilter extends Filterable
{
    public function titleFilter(Builder $query, mixed $value): Builder
    {
        return $query->where('title', 'like', "%{$value}%");
    }

    public function minViewsFilter(Builder $query, mixed $value): Builder
    {
        return $query->where('views', '>=', $value);
    }
}
```

Each method receives the builder and the value for its key, and returns the builder.

Pass the values to the constructor and the filter to the repository:

```php
$posts->filter(new PostFilter(['title' => 'i', 'min_views' => 15]))->all();   // "third"

$posts->filter(new PostFilter($request->query()))->paginate();
```

## How values are dispatched

- **A key with no matching method is ignored.** Passing a whole request is safe: only the keys
  you wrote a method for reach the query.
- **A key that is present is dispatched whatever its value** — `null` and `''` included. Guard
  inside the method when an empty value should mean "no filter":

  ```php
  public function titleFilter(Builder $query, mixed $value): Builder
  {
      if ($value === null || $value === '') {
          return $query;
      }

      return $query->where('title', 'like', "%{$value}%");
  }
  ```

- **Methods run in the order of the keys in the array**, not the order they are written in the
  class.
- The value is whatever the array holds. A value from a request is a string or an array;
  validate it before building a query from it, and never pass it as a column name.

## Hooks

`preHook()` runs before the filter methods and `postHook()` after them. Both receive the
builder and the whole array, and return the builder. Both are optional.

```php
class PostFilter extends Filterable
{
    public function preHook(Builder $query, array $filters): Builder
    {
        return $query->where('tenant_id', tenant()->id);
    }

    public function postHook(Builder $query, array $filters): Builder
    {
        return $query->orderBy('id');
    }
}
```

The order is `preHook` → the filter methods → `postHook`. The hooks run even when the array is
empty.

## A plain criterion

A filter that takes no input implements `FilterCriteria` directly:

```php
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

```php
$posts->filter(new PublishedFilter())->all();   // first, third
```

## Filters stay

A filter is not cleared by a call. It applies to every later call on the same repository
instance — reads **and writes** — until you remove it.

```php
$posts->filter(new PublishedFilter());

$posts->all();                       // first, third
$posts->all();                       // first, third
$posts->update(['title' => 'x'], 2); // throws ModelNotFoundException: post 2 is a draft
$posts->resetFilters()->all();       // first, second, third
```

| Method | Effect |
|---|---|
| `filter(FilterCriteria $filter)` | Adds a filter. Several can be added; they are applied in the order added. |
| `removeFilter(string $class)` | Removes every filter of exactly that class |
| `resetFilters()` | Removes all filters |
| `skipFilters(bool $status = true)` | Keeps the filters but stops applying them, until `skipFilters(false)` |
| `getFilters()` | The filters held, as a `Collection` |

```php
$posts->filter(new PublishedFilter())->skipFilters();

$posts->all();                       // first, second, third
$posts->skipFilters(false)->all();   // first, third
```

## Generate one

```bash
php artisan make:filter Post     # app/Filters/PostListFilter.php
```

See [Generators](generators.md#makefilter).
