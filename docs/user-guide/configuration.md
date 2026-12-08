# Configuration

The package reads two config files: its own `repository`, and your application's `bindings`.
It reads no environment variable itself.

## Publish the config

```bash
php artisan vendor:publish --provider="JoBins\LaravelRepository\LaravelRepositoryServiceProvider"
```

This writes `config/repository.php`:

```php
return [
    'pagination' => [
        'limit' => 10,
    ],

    'cache' => [
        'enabled' => true,
        'minutes' => 60,
        'store' => null,
        'prefix' => 'laravel-repository',
    ],
];
```

The package merges its own file under yours at the top level only. A whole section you leave
out keeps the package's values. Inside `cache`, a key you leave out falls back to the default
in the table below. Inside `pagination`, a missing `limit` makes `paginate()` use the model's
own page size (Eloquent's default is 15).

## `repository.pagination`

| Key | Default | Effect |
|---|---|---|
| `limit` | `10` | The page size `paginate()` uses when called without a limit |

## `repository.cache`

These apply to repositories that opt in to caching ([Caching](caching.md)).

| Key | Default | Effect |
|---|---|---|
| `enabled` | `true` | `false` turns caching off for every repository and stops all cache calls |
| `minutes` | `60` | Lifetime of a cached read, unless the repository sets `$cacheMinutes` |
| `store` | `null` | The cache store to use, by its name in `config/cache.php`. `null` uses the default store. |
| `prefix` | `laravel-repository` | Prefix of every cache key, tag and version token |

To drive one from the environment, read it in your published file:

```php
'cache' => [
    'enabled' => env('REPOSITORY_CACHE_ENABLED', true),
    'minutes' => 60,
    'store' => env('REPOSITORY_CACHE_STORE'),
    'prefix' => 'laravel-repository',
],
```

Changing `prefix` or `store` does not move existing entries: the old ones are left to expire.

## Generator settings

The [generator commands](generators.md) read these keys. They are not in the published file;
add the ones you want to change to `config/repository.php`.

| Key | Default | Effect |
|---|---|---|
| `repository_path` | `'app/Repositories'` | Directory for `make:repository`, relative to the base path |
| `repository_suffix` | `'EloquentRepository'` | Suffix of the generated repository class |
| `interface_suffix` | `'Repository'` | Suffix of the generated interface |
| `interface_subfolder` | `false` | `true` puts the interface in an `Interfaces/` subfolder |
| `transformer_path` | `base_path('app/Transformers')` | Directory for `make:transformer`, absolute, inside `app/` |
| `filter_path` | `base_path('app/Filters')` | Directory for `make:filter`, absolute, inside `app/` |

```php
return [
    'repository_path' => 'app/Repositories',
    'interface_subfolder' => true,
    'transformer_path' => app_path('Http/Transformers'),

    'pagination' => ['limit' => 10],
    'cache' => [/* … */],
];
```

## `bindings.repositories`

A map from a repository contract to its implementation. The package binds each pair in the
container when it boots. The file is yours; the package does not publish it.

```php
// config/bindings.php
return [
    'repositories' => [
        App\Repositories\PostRepository::class => App\Repositories\PostEloquentRepository::class,
        App\Repositories\UserRepository::class => App\Repositories\UserEloquentRepository::class,
    ],
];
```

Leaving the file out is fine: nothing is bound.
