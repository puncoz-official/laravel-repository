# Getting Started

## Requirements

- **PHP:** `^8.0`
- **Laravel:** `^9.0 | ^10.0 | ^11.0 | ^12.0 | ^13.0` (`illuminate/database`, `illuminate/support`)
- **Fractal:** `league/fractal ^0.20.1` (installed automatically)

## Installation

Install the package via Composer:

```bash
composer require puncoz/laravel-repository
```

Laravel's package auto-discovery automatically registers `JoBins\LaravelRepository\LaravelRepositoryServiceProvider`.

## Publishing Configuration

Publish the configuration file to `config/repository.php`:

```bash
php artisan vendor:publish --provider="JoBins\LaravelRepository\LaravelRepositoryServiceProvider"
```

See the [Configuration Reference](/reference/configuration) for every available option.

## Creating a Repository

### 1. Create a Repository Interface

Extend `JoBins\LaravelRepository\Contracts\RepositoryInterface`:

```php
<?php

namespace App\Repositories;

use JoBins\LaravelRepository\Contracts\RepositoryInterface;

interface UserRepository extends RepositoryInterface
{
    // Add custom repository methods here if needed
}
```

### 2. Create the Eloquent Implementation

Extend `JoBins\LaravelRepository\LaravelRepository` and implement `model()` to return the Eloquent model class string:

```php
<?php

namespace App\Repositories;

use App\Models\User;
use JoBins\LaravelRepository\LaravelRepository;

class UserEloquentRepository extends LaravelRepository implements UserRepository
{
    public function model(): string
    {
        return User::class;
    }
}
```

::: tip Artisan Generators
You can scaffold both the repository and its interface at once using `php artisan make:repository User`. See [Artisan Commands](/guide/artisan-commands).
:::

## Binding Interfaces

You have two ways to bind your repository interfaces to their implementations.

### Option A: Using `config/bindings/repositories.php` (Built-in)

`LaravelRepositoryServiceProvider` automatically reads `config('bindings.repositories')` on boot and binds each contract to its implementation in the Laravel service container.

Create `config/bindings/repositories.php`:

```php
<?php

use App\Repositories\UserEloquentRepository;
use App\Repositories\UserRepository;

return [
    UserRepository::class => UserEloquentRepository::class,
];
```

### Option B: Custom Service Provider

If you prefer managing bindings in a dedicated provider, bind them in a service provider's `register()` method:

```php
<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        collect(config('bindings.repositories'))->each(function (string $implementation, string $contract) {
            $this->app->bind($contract, $implementation);
        });
    }
}
```

In Laravel 11+, register your custom provider in `bootstrap/providers.php`:

```php
<?php

return [
    // Other service providers...
    App\Providers\RepositoryServiceProvider::class,
];
```

## Using the Repository

Inject the repository interface anywhere Laravel resolves dependencies (controllers, services, jobs, commands):

```php
<?php

namespace App\Http\Controllers;

use App\Repositories\UserRepository;

class UserController extends Controller
{
    public function __construct(
        private UserRepository $users
    ) {}

    public function index()
    {
        $users = $this->users->all();

        return view('users.index', compact('users'));
    }
}
```

## Next Steps

- Learn all query and CRUD helpers in [CRUD & Querying](/guide/core-usage)
- Scaffold classes with [Artisan Commands](/guide/artisan-commands)
- Add reusable query logic with [Filters & Scopes](/guide/filters-and-scopes)
- Enable opt-in query caching in [Repository Caching](/guide/caching)
