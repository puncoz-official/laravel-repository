# Laravel Repository Pattern Implementation

[![Latest Version on Packagist](https://img.shields.io/packagist/v/puncoz/laravel-repository.svg?style=flat-square)](https://packagist.org/packages/puncoz/laravel-repository)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/puncoz-official/laravel-repository/run-tests.yml?label=tests&branch=main)](https://github.com/puncoz-official/laravel-repository/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/puncoz-official/laravel-repository/php-cs-fixer.yml?label=code%20style&branch=main)](https://github.com/puncoz-official/laravel-repository/actions?query=workflow%3A"Check+%26+fix+styling"+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/puncoz/laravel-repository.svg?style=flat-square)](https://packagist.org/packages/puncoz/laravel-repository)

A lightweight and flexible implementation of the Repository Pattern for Laravel applications. This package provides a clean and consistent way to handle data access layers in your Laravel applications.

## Features

- Clean and simple Repository Pattern implementation
- Built-in filtering system with criteria pattern
- Data transformation using Fractal
- Scope query support
- Soft delete handling
- Opt-in repository-level query caching with automatic invalidation
- Eloquent model integration
- Flexible and extensible architecture

## Requirements

| Package | PHP | Laravel |
|---------|-----|---------|
| 2.x (unreleased) | ^8.2 (Laravel 13 requires ^8.3) | 12.74+, 13.44.1+ |
| 1.x | ^8.0 | 9 - 13 |

Laravel 9, 10 and 11 are not supported: every release of those lines is affected by security advisory
[PKSA-mdq4-51ck-6kdq](https://packagist.org/security-advisories/PKSA-mdq4-51ck-6kdq), and the minimums above are the
first Laravel releases not affected by any published advisory.

## Installation

You can install the package via composer:

```bash
composer require puncoz/laravel-repository
```

You can publish the config file with:

```bash
php artisan vendor:publish --provider="JoBins\LaravelRepository\LaravelRepositoryServiceProvider"
```

## Basic Usage

1. Create a repository interface:

```php
use JoBins\LaravelRepository\Contracts\RepositoryInterface;

interface UserRepository extends RepositoryInterface
{
    // Add custom methods if needed
}
```

2. Create a repository implementation:

```php
use JoBins\LaravelRepository\LaravelRepository;
use App\Models\User;

class UserEloquentRepository extends LaravelRepository implements UserRepository
{
    public function model(): string
    {
        return User::class;
    }
}
```

3. Register the repositories in the service provider:

```php
use JoBins\LaravelRepository\LaravelRepositoryServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register()
    {
        // ideally (for larger apps) recommended to maintain these bindings in config file (bindings/repositories.php)
        // bindings/repositories.php
        // return [
        //     UserRepository::class => UserEloquentRepository::class
        // ];  
        
        collect(config('bindings.repositories'))->each(function (string $implementation, string $contract) {
            $this->app->bind($contract, $implementation);
        });
    }
}
```
In Laravel 12 and 13, manually register your service provider in bootstrap/providers.php:
```php
return [
    // Other service providers...
    App\Providers\RepositoryServiceProvider::class,
];
```

4. Use the repository in your application:

```php
class UserController extends Controller
{
    public function __construct(
        private UserRepository $repository
    ) {}

    public function index()
    {
        $users = $this->repository->all();
        
        return view('users.index', compact('users'));
    }
}
```


✅ Ready to rock!

Now, Laravel will automatically resolve the correct repository implementation via the interface wherever it's type-hinted using constructor injection or service container resolution.

## ⚙️ New Artisan Commands

This package now includes three powerful Artisan commands to help scaffold Repositories, 
Transformers, and Filters with minimal effort.

🔧 Configuration 
You can customize the default paths via the repository file located at: config/repository.php

```php
return [
    'repository_path'     => env('REPOSITORY_PATH', 'app/Repositories'),
    'interface_subfolder' => env('REPOSITORY_INTERFACE_SUBFOLDER', true),
    'repository_suffix'   => env('REPOSITORY_SUFFIX', 'EloquentRepository'),
    'interface_suffix'    => env('REPOSITORY_INTERFACE_SUFFIX', 'Repository'),
    'transformer_path'    => env('TRANSFORMER_PATH', 'app/Transformers'),
    'filter_path'         => env('FILTER_PATH', 'app/Filters'),
];
```
📦 make:repository

* interface_subfolder:

* If true, the interface will be placed in an Interfaces/ subfolder.

* If false, it will be placed in the same folder as the repository.

Generate Repository and Interface as same time with:

```bash
php artisan make:repository {name}
```

Example

```bash
php artisan make:repository product/stock 
```

This will generate:

* app/Repositories/Product/StockRepository.php

* app/Repositories/Product/Interfaces/StockRepositoryInterface.php (if interface_subfolder is true)

* Or app/Repositories/Product/StockRepositoryInterface.php (if false)

It automatically handles:

* Folder creation

* Proper naming conventions

* Namespace and use statements

🔄 make:transformer

Generate a Transformer class.
```bash
php artisan make:transformer {name}
```

Example

```bash
php artisan make:transformer product/stock
```

✅ This will generate:

* app/Transformers/Product/StockTransformer.php

🔍 make:filter

Generate a Filter class for Eloquent query filtering.

```bash
php artisan make:filter {name}
```

Example

```bash
php artisan make:filter product/stock
```

✅ This will generate:

* app/Filters/Product/StockFilter.php


🧠 💡 Notes

* Slashes (/) in names are used to create subdirectories automatically.

* All files are created with proper namespaces and boilerplate code to get you started instantly.

* You can override default paths using the config file or environment variables.

## Available Methods

### Basic Operations
- `all(array $columns = ['*'])`: Get all records
- `find(int|string $modelId, array $columns = ['*'])`: Find by ID
- `findByField(string $field, mixed $value, array $columns = ['*'])`: Find by field
- `getByField(string $field, mixed $value, array $columns = ['*'])`: Get multiple (list/collection) by field
- `create(array $data)`: Create new record
- `update(array $data, int|string $modelId)`: Update record
- `delete(int|string $modelId)`: Delete record
- `deleteWhere(array $where)`: Delete by conditions
- `updateOrCreate(array $queries, array $values = [])`: Update or create record

### Filtering and Scopes
- `filter(FilterCriteria $filter)`: Apply filter criteria
- `skipFilters(bool $status = true)`: Skip filters
- `resetFilters()`: Reset all filters
- `scopeQuery(Closure $scopeQuery)`: Add query scope

### Data Transformation
- `setTransformer(TransformerAbstract|string $transformer)`: Set transformer
- `skipTransformer(bool $skip = true)`: Skip transformation
- `present(Collection|AbstractPaginator|Model $data)`: Present data using transformer

### Relations
- `with(string|array $relations)`: Eager load relations
- `setIncludes(array|string $includes)`: Set transformer includes

## Creating Custom Filters

1. Create a filter class:

```php
use Illuminate\Database\Eloquent\Builder;
use JoBins\LaravelRepository\Filters\Filterable;

class UserFilter extends Filterable
{
    /**
     * Hook that runs before any filter methods
     * [optional method]
     */
    public function preHook(Builder $query, array $filters): Builder
    {
        return $query;
    }

    /**
     * Filter method for 'search' query/filter parameter
     * Method name must be in camelCase with 'Filter' suffix
     * Second parameter will be the value from queries/filters array (coming in the constructor)
     */
    public function searchFilter(Builder $query, ?string $search): Builder
    {
        return $query->where(function (Builder $query) use ($search) {
            $query->orWhere('name', 'ilike', "%{$search}%")
                  ->orWhere('email', 'ilike', "%{$search}%");
        });
    }

    /**
     * Filter method for 'status' query/filter parameter
     */
    public function statusFilter(Builder $query, ?string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Filter method for 'created_at' query/filter parameter
     * Example of how query/filter parameter names are converted to method names:
     * 'created_at' => 'createdAtFilter'
     */
    public function createdAtFilter(Builder $query, ?string $date): Builder
    {
        return $query->whereDate('created_at', $date);
    }

    /**
     * Hook that runs after all filter methods
     */
    public function postHook(Builder $query, array $filters): Builder
    {
        return $query;
    }
}
```

2. Apply the filter with queries:

```php
// In your controller or service
$queries = [
    'search' => 'john',           // Will call searchFilter()
    'status' => 'active',         // Will call statusFilter()
    'created_at' => '2025-04-14', // Will call createdAtFilter()
];

// or,
$queries = $request->all();

$users = $repository
    ->filter(new UserFilter($queries))
    ->all();
```

### How Filters Work

1. **Query Parameter to Method Mapping**:
   - queries/filters array is passed to the constructor
   - Query/filter parameters (keys in the array passed to the constructor) are automatically mapped to filter methods
   - Method names must be in camelCase and end with 'Filter' suffix
   - Examples:
     - `search` => `searchFilter()`
     - `user_status` => `userStatusFilter()`
     - `created_at` => `createdAtFilter()`

2. **Filter Method Signature**:
   ```php
   public function someKeyFilter(Builder $query, mixed $value): Builder
   ```
   - First parameter: Eloquent Query builder instance
   - Second parameter: Value from the queries array
   - Must return: Eloquent Query Builder instance

3. **Filter Lifecycle**:
   ```
   preHook -> filterMethods -> postHook
   ```
   - `preHook`: Runs before any filter methods
   - Filter methods: Run in the order they are defined
   - `postHook`: Runs after all filter methods

4. **Optional Methods**:
   - All filter methods are optional
   - `preHook` and `postHook` are optional
   - Only methods matching query parameters will be called

## Data Transformation

The package uses [Fractal Transformers](https://fractal.thephpleague.com/transformers/) for data transformation. Here's how to implement transformers:

1. Create a transformer class:

```php
use League\Fractal\TransformerAbstract;
use App\Models\User;

class UserTransformer extends TransformerAbstract
{
    protected array $availableIncludes = [
        'posts',
        'comments'
    ];

    public function transform(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'created_at' => $user->created_at->toISOString(),
            'updated_at' => $user->updated_at->toISOString(),
        ];
    }

    public function includePosts(User $user)
    {
        return $this->collection($user->posts, new PostTransformer());
    }

    public function includeComments(User $user)
    {
        return $this->collection($user->comments, new CommentTransformer());
    }
}
```

2. Use transformation in your application:

```php
// Get transformed data
$users = $repository->all(); // Returns non-transformed data (collection)

// Set transformer to the repository
// All subsequent queries (all, find, findByField, getByField etc.) will use this transformer and return transformed data
$users = $repository->setTransformer(UserTransformer::class)->all();

// Include relations in transformation
$users = $repository
    ->setTransformer(UserTransformer::class)
    ->setIncludes(['posts', 'comments'])
    ->all();

// Skip transformer for specific query
$rawUsers = $repository
    ->skipTransformer()
    ->all(); // Returns raw data
```

## Repository Caching

Query caching is opt-in per repository. Implement `CacheableInterface` and use the `CacheableRepository` trait on any repository extending `LaravelRepository`. Repositories that do not opt in never cache reads; while `repository.cache.enabled` is `true`, Eloquent model writes perform two cheap cache lookups (checking the model and table tracked/version keys) and never flush untracked models. Setting `repository.cache.enabled` to `false` disables those lookups completely.

```php
use App\Models\Post;
use JoBins\LaravelRepository\Contracts\CacheableInterface;
use JoBins\LaravelRepository\LaravelRepository;
use JoBins\LaravelRepository\Traits\CacheableRepository;

class PostRepository extends LaravelRepository implements CacheableInterface
{
    use CacheableRepository;

    // Optional: override default cache lifetime (in minutes)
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

### Configuration

Publish `config/repository.php` to customize global cache defaults:

```php
return [
    'pagination' => [
        'limit' => 10,
    ],

    'cache' => [
        'enabled' => true,                 // Globally enable or disable repository caching
        'minutes' => 60,                   // Default TTL in minutes when $cacheMinutes is not set
        'store' => null,                   // Cache store name (null uses Laravel's default store)
        'prefix' => 'laravel-repository',  // Prefix for cache keys, tags, and version keys
    ],
];
```

### How It Works

- **Read methods only:** `all`, `paginate`, `find`, `findByField`, `getByField`, `getWhere`, `getWhereIn`, `getWhereNotIn`, and `getWhereBetween` are cached. Write methods are never cached.
- **Method filtering:** If `$cacheOnly` is non-empty, only listed methods are cached (even if `$cacheExcept` is also set). Otherwise, if `$cacheExcept` is non-empty, all read methods except those listed are cached. When neither is set, all read methods are cached.
- **Collision-free keys:** Cache keys incorporate the repository class, model class, method name, arguments, applied query state (filters, scopes, `where`, `orderBy`, `with`, joins, soft-delete scopes), current pagination page and path, and active transformer/includes state. Eager-load constraint closures are evaluated when deriving the cache key (so they run once on a cache hit and twice on a cache miss); keep constraint closures side-effect free. Relations with a closure `withDefault` are not cached and run directly against the database.
- **Automatic invalidation:** The model's cache is automatically flushed on `create`, `update`, `updateOrCreate`, `delete`, `deleteWhere`, `deleteWhereIn`, and `deleteWhereNotIn` through the repository, as well as on Eloquent model events (`created`, `updated`, `deleted`, `restored`, `forceDeleted`) for models and tables that have been read through a cacheable repository so writes outside the repository stay consistent. Queries with eager-loaded relations (`with(...)`) or `join(...)` clauses are also tracked against the related models and tables, so changes to related models automatically invalidate those queries without touching unrelated cached queries. Note: mass operations that bypass Eloquent model events — such as `Model::query()->update(...)`, `Model::where(...)->delete()`, or raw `DB::table(...)->update(...)` / `delete()` — do not fire model events and will leave cached reads stale until TTL expires; call `$repository->flushCache()` manually after those writes.
- **Transaction safety:** Reads executed inside an open database transaction bypass the cache so uncommitted rows are never cached. Write invalidations are deferred via `afterCommit`, keeping the cache intact on rollback and flushing cleanly after commit.
- **Tag & non-tag stores:** Stores that support cache tags (such as `redis`, `memcached`, `array`) flush via model and table tags (only for tracked models/tables on global model events). Non-taggable stores (such as `file` and `database`) automatically fall back to atomic per-model and per-table version tokens.
- **Cache-aside consistency windows:** As with any cache-aside design, a narrow check-then-put race window remains possible between the version re-check and the `put` call under extreme concurrency. In addition, on taggable stores such as Redis, if a tracked-marker key is evicted while tagged entries survive, global model-event invalidation will be skipped for that model until TTL expires (or `$repository->flushCache()` is called manually).

### Bypassing and Flushing Cache

```php
// Bypass cache for a single call
$freshPosts = $repository->skipCache()->all();

// Manually flush this repository's model cache
$repository->flushCache();

// Disable caching globally at runtime
config()->set('repository.cache.enabled', false);
```

## Testing

The test suite uses [Pest](https://pestphp.com) on top of [Orchestra Testbench](https://packages.tools/testbench) with an in-memory SQLite database, so no external services are needed.

```bash
composer install
composer test          # run the Pest suite
composer test-coverage # run the suite with code coverage (requires Xdebug or PCOV)
composer analyse       # run PHPStan (Larastan) static analysis on src/ and config/
```

- `tests/Unit` covers standalone classes such as the serializer and the Fractal param bag.
- `tests/Feature` boots the package inside Testbench and covers the service provider, the `make:repository`, `make:transformer` and `make:filter` commands, and the `LaravelRepository` base class.
- Generator command tests write into a temporary base path that is removed after each test.

Static analysis settings live in `phpstan.neon.dist`. CI runs Pest and PHPStan for every supported PHP and Laravel combination (see `.github/workflows/run-tests.yml`).

## Contributing

Please see [CONTRIBUTING](.github/CONTRIBUTING.md) for details.

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## Credits

- [Puncoz Nepal](https://github.com/puncoz)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
