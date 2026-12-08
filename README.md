# Laravel Repository

[![Latest Version on Packagist](https://img.shields.io/packagist/v/puncoz/laravel-repository.svg?style=flat-square)](https://packagist.org/packages/puncoz/laravel-repository)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/puncoz-official/laravel-repository/run-tests.yml?label=tests&branch=main)](https://github.com/puncoz-official/laravel-repository/actions/workflows/run-tests.yml)
[![PHPStan](https://img.shields.io/github/actions/workflow/status/puncoz-official/laravel-repository/phpstan.yml?label=phpstan&branch=main)](https://github.com/puncoz-official/laravel-repository/actions/workflows/phpstan.yml)
[![Total Downloads](https://img.shields.io/packagist/dt/puncoz/laravel-repository.svg?style=flat-square)](https://packagist.org/packages/puncoz/laravel-repository)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE.md)

> A lightweight Repository pattern for Laravel on top of Eloquent — reads and writes, filter
> criteria, query scopes, soft deletes, Fractal transformers and opt-in query caching that
> invalidates itself.

```php
use App\Models\Post;
use JoBins\LaravelRepository\LaravelRepository;

class PostRepository extends LaravelRepository
{
    public function model(): string
    {
        return Post::class;
    }
}

$posts = app(PostRepository::class);

$posts->all();                                        // Collection of Post
$posts->find(1);                                      // Post, or ModelNotFoundException
$posts->orderBy('views', 'desc')->paginate(20);       // LengthAwarePaginator
$posts->filter(new PostFilter($request->all()))->all();
$posts->setTransformer(PostTransformer::class)->find(1);   // ['id' => 1, 'title' => 'FIRST']
```

## Features

- **Reads and writes** — `all`, `paginate`, `find`, `findByField`, `getByField`, `getWhere`,
  `getWhereIn`, `getWhereNotIn`, `getWhereBetween`, `create`, `update`, `updateOrCreate`,
  `delete`, `deleteWhere`, `deleteWhereIn`, `deleteWhereNotIn`.
- **Filters** — a filter class turns `['status' => 'active']` into a call to `statusFilter()`.
  Filters stay on the repository until they are reset.
- **Scopes** — `scopeQuery()` adds any Eloquent constraint to the next call only.
- **Soft deletes** — `withTrashed()` and `onlyTrashed()`.
- **Transformers** — set a [Fractal](https://fractal.thephpleague.com) transformer and every
  read and write returns arrays, with includes and pagination meta.
- **Caching** — opt in per repository. Reads are cached under collision-free keys and flushed
  on every write, including writes made outside the repository and writes to related models.
- **Generators** — `make:repository`, `make:transformer`, `make:filter`.
- **Tested on every supported pair** — PHP 8.2 to 8.5 with Laravel 12 and 13, in CI.

## Requirements

| Package | PHP | Laravel |
|---|---|---|
| 2.x (unreleased) | `^8.2` (Laravel 13 needs 8.3) | 12.74 and up, 13.44.1 and up |
| 1.x | `^8.0` | 9 to 13 |

Laravel 9, 10 and 11 are not supported by 2.x: every release of those lines is affected by
security advisory [PKSA-mdq4-51ck-6kdq](https://packagist.org/security-advisories/PKSA-mdq4-51ck-6kdq),
and the minimums above are the first Laravel releases with no published advisory against them.

## Installation

```bash
composer require puncoz/laravel-repository
```

The service provider is discovered automatically. To change the defaults, publish the config:

```bash
php artisan vendor:publish --provider="JoBins\LaravelRepository\LaravelRepositoryServiceProvider"
```

## Usage

**1. Write a contract and a repository.**

```php
namespace App\Repositories;

use JoBins\LaravelRepository\Contracts\RepositoryInterface;

interface PostRepository extends RepositoryInterface
{
}
```

```php
namespace App\Repositories;

use App\Models\Post;
use JoBins\LaravelRepository\LaravelRepository;

class PostEloquentRepository extends LaravelRepository implements PostRepository
{
    public function model(): string
    {
        return Post::class;
    }
}
```

**2. Bind them.** The package binds every pair it finds under `bindings.repositories`, so a
config file is all it takes:

```php
// config/bindings.php
return [
    'repositories' => [
        App\Repositories\PostRepository::class => App\Repositories\PostEloquentRepository::class,
    ],
];
```

**3. Type-hint the contract.**

```php
class PostController extends Controller
{
    public function __construct(private PostRepository $posts)
    {
    }

    public function index()
    {
        return view('posts.index', ['posts' => $this->posts->paginate()]);
    }
}
```

The step-by-step version, with the Laravel version notes, is in
[**Getting started**](docs/user-guide/getting-started.md).

## Using an AI coding agent

Paste this into Claude Code, Cursor, Copilot or another coding agent, and change the last line
to your task:

```text
Add the Composer package "puncoz/laravel-repository" to this Laravel project. Before writing
code, read docs/user-guide/api-reference.md and docs/user-guide/limitations.md in
https://github.com/puncoz-official/laravel-repository and use only the methods they list.
Repositories extend JoBins\LaravelRepository\LaravelRepository and are bound through
config/bindings.php. find() and findByField() throw ModelNotFoundException when nothing
matches: handle it, and do not reuse a repository after it threw.

My task: move the queries in PostController into a PostRepository.
```

More prompts, and rules to keep in your project's `AGENTS.md`:
[**Using an AI coding agent**](docs/user-guide/ai-agents.md).

## API at a glance

The full reference, with signatures, return types and exceptions, is the
[**API reference**](docs/user-guide/api-reference.md).

### [Reading](docs/user-guide/repositories.md#reading)

| Method | Returns |
|---|---|
| `all(array $columns = ['*'])` | Every record |
| `paginate(?int $limit = null, array $columns = ['*'])` | A page; `$limit` defaults to `repository.pagination.limit` (10) |
| `find(int\|string $id, array $columns = ['*'])` | One record, or `ModelNotFoundException` |
| `findByField(string $field, mixed $value, array $columns = ['*'])` | The first match, or `ModelNotFoundException` |
| `getByField(string $field, mixed $value, array $columns = ['*'])` | Every match |
| `getWhere(array $conditions, array $columns = ['*'])` | Records matching `where($conditions)` |
| `getWhereIn(string $field, array $values, array $columns = ['*'])` | Records whose field is in the list |
| `getWhereNotIn(string $field, array $values, array $columns = ['*'])` | Records whose field is not in the list |
| `getWhereBetween(string $field, array $values, array $columns = ['*'])` | Records whose field is between two values |

### [Writing](docs/user-guide/repositories.md#writing)

| Method | Does |
|---|---|
| `create(array $data)` | Inserts and returns the record |
| `update(array $data, int\|string $id)` | Updates and returns the record, or `ModelNotFoundException` |
| `updateOrCreate(array $queries, array $values = [])` | Updates the first match or creates one |
| `delete(int\|string $id)` | Deletes one record |
| `deleteWhere(array $where)` | Deletes records matching the conditions |
| `deleteWhereIn(string $column, array $values)` · `deleteWhereNotIn(…)` | Deletes by list |

### Shaping the query

| Method | Lasts | Guide |
|---|---|---|
| `orderBy(string $column, string $direction = 'asc')` | The next call | [Repositories](docs/user-guide/repositories.md#shaping-the-next-call) |
| `with(string\|array $relations)` | The next call | [Repositories](docs/user-guide/repositories.md#shaping-the-next-call) |
| `scopeQuery(Closure $scope)` | The next call | [Repositories](docs/user-guide/repositories.md#shaping-the-next-call) |
| `withTrashed()` · `onlyTrashed()` | The next call | [Repositories](docs/user-guide/repositories.md#soft-deletes) |
| `filter(FilterCriteria $filter)` · `removeFilter()` · `resetFilters()` · `skipFilters()` | Until reset | [Filters](docs/user-guide/filters.md) |
| `setTransformer()` · `setIncludes()` · `skipTransformer()` · `resetTransformer()` | Until reset | [Transformers](docs/user-guide/transformers.md) |
| `skipCache()` · `flushCache()` | The next call · now | [Caching](docs/user-guide/caching.md) |
| `getBuilder()` | — returns the Eloquent builder with filters and scope applied | [Repositories](docs/user-guide/repositories.md#the-escape-hatch) |

### Filters

```php
use Illuminate\Database\Eloquent\Builder;
use JoBins\LaravelRepository\Filters\Filterable;

class PostFilter extends Filterable
{
    public function statusFilter(Builder $query, mixed $value): Builder
    {
        return $query->where('status', $value);
    }

    public function minViewsFilter(Builder $query, mixed $value): Builder   // key: min_views
    {
        return $query->where('views', '>=', $value);
    }
}

$posts->filter(new PostFilter(['status' => 'published', 'min_views' => 15]))->all();
```

### Transformers

```php
$posts->setTransformer(PostTransformer::class)->setIncludes('comments')->find(1);
// ['id' => 1, 'title' => 'FIRST', 'comments' => [['body' => 'nice']]]

$posts->setTransformer(PostTransformer::class)->paginate(2);
// [0 => [...], 1 => [...], 'meta' => ['pagination' => ['total' => 3, 'count' => 2, 'per_page' => 2, ...]]]
```

### Caching

```php
use JoBins\LaravelRepository\Contracts\CacheableInterface;
use JoBins\LaravelRepository\Traits\CacheableRepository;

class PostEloquentRepository extends LaravelRepository implements PostRepository, CacheableInterface
{
    use CacheableRepository;

    protected $cacheMinutes = 90;                  // optional; default is repository.cache.minutes
    protected $cacheOnly = ['all', 'paginate'];    // optional; or $cacheExcept

    public function model(): string
    {
        return Post::class;
    }
}

$posts->all();                  // queries the database
$posts->all();                  // served from the cache
$posts->create([...]);          // flushes it
$posts->skipCache()->all();     // one uncached call
```

### Generators

```bash
php artisan make:repository Product/Stock    # app/Repositories/Product/StockEloquentRepository.php + StockRepository.php
php artisan make:transformer Product/Stock   # app/Transformers/Product/StockTransformer.php
php artisan make:filter Product/Stock        # app/Filters/Product/StockListFilter.php
```

## Good to know

The full list, with a workaround for each, is in
[**limitations**](docs/user-guide/limitations.md).

- **Filters stay; ordering, eager loads and scopes do not.** `orderBy`, `with` and `scopeQuery`
  apply to the next call and are then cleared. A filter, the transformer and its includes stay
  on the repository until you reset them.
- **Filters apply to writes too.** With a filter set, `update` and `delete` only find records
  the filter lets through.
- **Do not reuse a repository after it threw.** When a call such as `find()` throws, a
  repository without caching keeps that call's constraints for the next call. Resolve a fresh
  instance, or call the method inside the request that will not use the repository again.
- **`delete($id)` on a missing id is a PHP `Error`**, not a `ModelNotFoundException`.
- **The generated repository extends `App\Repositories\Base\Repository`**, which your
  application provides — see [Generators](docs/user-guide/generators.md).
- **Mass updates bypass cache invalidation.** `Post::where(...)->update(...)` fires no model
  event; call `$posts->flushCache()` after it.

## Documentation

| | |
|---|---|
| [Getting started](docs/user-guide/getting-started.md) | Install, write a repository, bind it, use it |
| [Repositories](docs/user-guide/repositories.md) | Reading, writing, ordering, eager loading, scopes, soft deletes, what a call resets |
| [Filters](docs/user-guide/filters.md) | Filter classes, hooks, criteria, removing and skipping |
| [Transformers](docs/user-guide/transformers.md) | Fractal transformers, includes, the shape of the output |
| [Caching](docs/user-guide/caching.md) | Opting in, what is cached, when it is flushed, transactions, stores |
| [Generators](docs/user-guide/generators.md) | The three Artisan commands and their settings |
| [Configuration](docs/user-guide/configuration.md) | Every config key and its default |
| [API reference](docs/user-guide/api-reference.md) | Every public method: signature, return, exceptions |
| [Limitations](docs/user-guide/limitations.md) | Edge cases and workarounds |
| [Using an AI coding agent](docs/user-guide/ai-agents.md) | Prompts to paste, rules for your `AGENTS.md` |
| [Maintainer guide](docs/maintainer-guide/index.md) | Architecture, caching internals, development, release, security, decisions |

## Contributing

Issues and pull requests are welcome. Start with [**`CONTRIBUTING.md`**](.github/CONTRIBUTING.md).

In short: **every feature and functional change starts with an ADR** in the
[decision records](docs/maintainer-guide/adr/index.md) that the owner approves before code is
written. Any change a consumer can observe ships its
[API reference](docs/user-guide/api-reference.md) update and a semver decision with it. Tests
are part of every change. Unclear API or behaviour questions are asked, not guessed. The working
agreement itself, for people and AI agents alike, is [`AGENTS.md`](AGENTS.md).

```bash
composer install
composer test       # Pest on Testbench, in-memory SQLite
composer analyse    # PHPStan with Larastan
```

| | |
|---|---|
| [Development](docs/maintainer-guide/development.md) | Setup, commands, the test layout, what CI runs |
| [Security policy](.github/SECURITY.md) | **Report a vulnerability privately**, never in a public issue |
| [Changelog](CHANGELOG.md) | What changed in each release |

## Credits

- [Puncoz Nepal](https://github.com/puncoz)
- [All contributors](https://github.com/puncoz-official/laravel-repository/graphs/contributors)

## License

[MIT](LICENSE.md) © Puncoz Nepal
