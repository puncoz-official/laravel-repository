---
layout: home

hero:
  name: Laravel Repository
  text: Clean Repository Pattern for Laravel
  tagline: A lightweight, flexible data access layer with criteria filtering, Fractal transformers, Artisan generators, and opt-in query caching.
  image:
    src: /logo.svg
    alt: Laravel Repository
  actions:
    - theme: brand
      text: Get Started →
      link: /guide/getting-started
    - theme: alt
      text: Repository Caching
      link: /guide/caching
    - theme: alt
      text: View on GitHub
      link: https://github.com/puncoz-official/laravel-repository

features:
  - icon: 🧱
    title: Clean Repository Pattern
    details: Consistent CRUD, finder, pagination, ordering, eager loading, and soft-delete methods behind a clean RepositoryInterface contract.
  - icon: ⚡
    title: Opt-In Query Caching
    details: Add CacheableInterface and CacheableRepository for automatic invalidation on writes, Eloquent events, related models, and joins—with tag and non-tag store support.
  - icon: 🔍
    title: Criteria Filtering & Scopes
    details: Encapsulate reusable query filters with Filterable classes, lifecycle hooks (preHook/postHook), and ad-hoc scopeQuery closures.
  - icon: ✨
    title: Fractal Transformers
    details: Transform models, collections, and paginators using League Fractal with eager include support and a clean DataArraySerializer.
  - icon: 🛠️
    title: Artisan Generators
    details: Scaffold repositories, interfaces, filters, and transformers in seconds with make:repository, make:filter, and make:transformer.
  - icon: ✅
    title: Laravel 9 – 13 Ready
    details: Supports PHP 8.0+ and Laravel 9 through 13, verified with Pest and Larastan static analysis.
---

<div class="home-showcase">

## Quick Start

Install the package and publish the configuration file in two commands:

```bash
composer require puncoz/laravel-repository
php artisan vendor:publish --provider="JoBins\LaravelRepository\LaravelRepositoryServiceProvider"
```

<div class="home-showcase-grid">
<div class="home-showcase-card">

### Define a Cacheable Repository

Opt in to automatic query caching with a single interface and trait:

```php
use App\Models\Post;
use JoBins\LaravelRepository\Contracts\CacheableInterface;
use JoBins\LaravelRepository\LaravelRepository;
use JoBins\LaravelRepository\Traits\CacheableRepository;

class PostEloquentRepository extends LaravelRepository implements CacheableInterface
{
    use CacheableRepository;

    protected $cacheMinutes = 60;

    public function model(): string
    {
        return Post::class;
    }
}
```

</div>
<div class="home-showcase-card">

### Query with Filters & Relations

Chain filters, eager loads, ordering, and pagination fluently:

```php
$posts = $this->posts
    ->filter(new PostListFilter($request->all()))
    ->with('comments')
    ->orderBy('created_at', 'desc')
    ->paginate(15);
```

Read the full [Getting Started](/guide/getting-started) guide or explore [Repository Caching](/guide/caching).

</div>
</div>
</div>
