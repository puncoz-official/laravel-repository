---
layout: home

hero:
  name: Laravel Repository
  text: Clean Repository Pattern for Laravel
  tagline: A lightweight, flexible data access layer with criteria filtering, Fractal transformers, Artisan generators, and opt-in query caching.
  actions:
    - theme: brand
      text: Get Started
      link: /guide/getting-started
    - theme: alt
      text: Repository Caching
      link: /guide/caching
    - theme: alt
      text: View on GitHub
      link: https://github.com/puncoz-official/laravel-repository

features:
  - title: Clean Repository Pattern
    details: Consistent CRUD, finder, pagination, ordering, eager loading, and soft-delete methods behind a clean RepositoryInterface contract.
  - title: Opt-In Query Caching
    details: Add CacheableInterface and CacheableRepository for automatic invalidation on writes, Eloquent events, related models, and joins—with tag and non-tag store support.
  - title: Criteria Filtering & Scopes
    details: Encapsulate reusable query filters with Filterable classes, lifecycle hooks (preHook/postHook), and ad-hoc scopeQuery closures.
  - title: Fractal Transformers
    details: Transform models, collections, and paginators using League Fractal with eager include support and a clean DataArraySerializer.
  - title: Artisan Generators
    details: Scaffold repositories, interfaces, filters, and transformers in seconds with make:repository, make:filter, and make:transformer.
  - title: Laravel 9 – 13 Ready
    details: Supports PHP 8.0+ and Laravel 9 through 13, verified with Pest and Larastan static analysis.
---

## Quick Install

```bash
composer require puncoz/laravel-repository
```

Publish the configuration file:

```bash
php artisan vendor:publish --provider="JoBins\LaravelRepository\LaravelRepositoryServiceProvider"
```

Head over to the [Getting Started](/guide/getting-started) guide to create and bind your first repository.
