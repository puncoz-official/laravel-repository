# Getting started

## Install

```bash
composer require puncoz/laravel-repository
```

Laravel discovers `JoBins\LaravelRepository\LaravelRepositoryServiceProvider` on its own. It
needs PHP 8.2 or newer and Laravel 12.74+ or 13.44.1+ (Laravel 13 itself needs PHP 8.3).

Publishing the config is optional — do it when you want to change a default
([Configuration](configuration.md)):

```bash
php artisan vendor:publish --provider="JoBins\LaravelRepository\LaravelRepositoryServiceProvider"
```

This writes `config/repository.php`.

## Write a repository

A repository extends `LaravelRepository` and names its model. That is the whole class:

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

Its contract extends the package's `RepositoryInterface`, so every built-in method is on it,
and you add your own beside them:

```php
namespace App\Repositories;

use JoBins\LaravelRepository\Contracts\RepositoryInterface;

interface PostRepository extends RepositoryInterface
{
    // public function published(): Collection|array;
}
```

`model()` must return the class name of an Eloquent model. Anything else throws
`LaravelRepositoryException` when the repository is constructed.

The contract is optional. A repository can be type-hinted by its class, and the container
builds it without any binding.

## Bind the contract

The package reads `config('bindings.repositories')` when it boots and binds each contract to
its implementation. Create the file:

```php
// config/bindings.php
return [
    'repositories' => [
        App\Repositories\PostRepository::class => App\Repositories\PostEloquentRepository::class,
    ],
];
```

If you would rather bind in your own service provider, leave that config out and call
`$this->app->bind(PostRepository::class, PostEloquentRepository::class)` there. A provider
of your own is listed in `bootstrap/providers.php`.

The binding is not a singleton: each resolution gets its own repository, with its own filters
and transformer.

## Use it

```php
namespace App\Http\Controllers;

use App\Repositories\PostRepository;

class PostController extends Controller
{
    public function __construct(private PostRepository $posts)
    {
    }

    public function index()
    {
        return view('posts.index', [
            'posts' => $this->posts->orderBy('created_at', 'desc')->paginate(),
        ]);
    }

    public function show(int $id)
    {
        return view('posts.show', ['post' => $this->posts->find($id)]);
    }
}
```

`find()` throws Eloquent's `ModelNotFoundException` when there is no such record, which Laravel
turns into a 404 response.

## Generate the files

The package can write the classes for you — read [Generators](generators.md) first: the
generated repository extends a base class your application has to provide.

```bash
php artisan make:repository Post
php artisan make:transformer Post
php artisan make:filter Post
```

## Next

- [Repositories](repositories.md) — every method, and which settings last beyond one call.
- [Limitations](limitations.md) — a short list of edge cases worth knowing before production.
