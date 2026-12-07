# Configuration Reference

Publish the configuration file to `config/repository.php`:

```bash
php artisan vendor:publish --provider="JoBins\LaravelRepository\LaravelRepositoryServiceProvider"
```

## Published `config/repository.php`

The default configuration file shipped with the package:

```php
<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Repository Pagination Limit Default
    |--------------------------------------------------------------------------
    */
    'pagination' => [
        'limit' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Repository Cache Configuration
    |--------------------------------------------------------------------------
    */
    'cache' => [
        'enabled' => true,
        'minutes' => 60,
        'store' => null,
        'prefix' => 'laravel-repository',
    ],
];
```

### Pagination

| Key | Type | Default | Description |
| --- | --- | --- | --- |
| `pagination.limit` | `int` | `10` | Default number of items per page when calling `$repository->paginate()` without an explicit `$limit`. |

### Cache

| Key | Type | Default | Description |
| --- | --- | --- | --- |
| `cache.enabled` | `bool` | `true` | Globally enables or disables repository caching. When `false`, cached reads bypass the cache and global Eloquent model-event listeners skip tracked-key lookups completely. |
| `cache.minutes` | `int` | `60` | Default cache TTL in minutes when a repository does not define `$cacheMinutes`. |
| `cache.store` | `string\|null` | `null` | Name of the Laravel cache store to use (from `config/cache.php`). `null` uses your application's default cache store. |
| `cache.prefix` | `string` | `'laravel-repository'` | Prefix applied to all cache keys, tags, tracked markers, and version keys created by the package. |

## Generator Commands

The Artisan generator commands (`make:repository`, `make:transformer`, `make:filter`) also read optional keys from `config/repository.php`. You can add any of these keys to customize where and how files are generated:

```php
return [
    // ...
    'repository_path'     => env('REPOSITORY_PATH', 'app/Repositories'),
    'interface_subfolder' => env('REPOSITORY_INTERFACE_SUBFOLDER', false),
    'repository_suffix'   => env('REPOSITORY_SUFFIX', 'EloquentRepository'),
    'interface_suffix'    => env('REPOSITORY_INTERFACE_SUFFIX', 'Repository'),
    'transformer_path'    => env('TRANSFORMER_PATH', base_path('app/Transformers')),
    'filter_path'         => env('FILTER_PATH', base_path('app/Filters')),
];
```

| Key | Type | Default | Used By | Description |
| --- | --- | --- | --- | --- |
| `repository_path` | `string` | `'app/Repositories'` | `make:repository` | Relative path from `base_path()` where repository classes are generated. |
| `interface_subfolder` | `bool` | `false` | `make:repository` | When `true`, places generated interfaces inside an `Interfaces/` subdirectory and appends `\Interfaces` to their namespace. |
| `repository_suffix` | `string` | `'EloquentRepository'` | `make:repository` | Suffix appended to generated repository implementation class names. |
| `interface_suffix` | `string` | `'Repository'` | `make:repository` | Suffix appended to generated repository interface names. |
| `transformer_path` | `string` | `base_path('app/Transformers')` | `make:transformer` | Directory path where transformer classes are generated. |
| `filter_path` | `string` | `base_path('app/Filters')` | `make:filter` | Directory path where filter classes are generated. |

## Repository Bindings (`config/bindings/repositories.php`)

On boot, `LaravelRepositoryServiceProvider` reads `config('bindings.repositories')` and automatically binds each interface to its implementation in Laravel's container:

```php
<?php

// config/bindings/repositories.php
use App\Repositories\PostEloquentRepository;
use App\Repositories\PostRepository;

return [
    PostRepository::class => PostEloquentRepository::class,
];
```
