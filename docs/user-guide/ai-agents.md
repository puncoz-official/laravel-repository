# Using an AI coding agent

Coding agents write better code against this package when they read its reference first and
are told the few things that are easy to get wrong. This page has prompts to paste and rules to
keep in your application's `AGENTS.md` or `CLAUDE.md`.

## A prompt to start from

Change the last line to your task.

```text
Add the Composer package "puncoz/laravel-repository" to this Laravel project. Before writing
code, read docs/user-guide/api-reference.md and docs/user-guide/limitations.md in
https://github.com/puncoz-official/laravel-repository and use only the methods they list.
Repositories extend JoBins\LaravelRepository\LaravelRepository and are bound through
config/bindings.php. find() and findByField() throw ModelNotFoundException when nothing
matches: handle it, and do not reuse a repository after it threw.

My task: move the queries in PostController into a PostRepository.
```

An installed copy in `vendor/puncoz/laravel-repository/` has the `README.md` and the source, but
not these guides: `docs/` is left out of the Composer archive. Point the agent at the
repository URL for them.

## Prompts for common tasks

**Add filtering to a list endpoint**

```text
Using puncoz/laravel-repository, add a filter class for the posts list that extends
JoBins\LaravelRepository\Filters\Filterable. One method per query parameter, named
<camelCaseKey>Filter(Builder $query, mixed $value): Builder. Each method must return the query
unchanged when its value is null or an empty string. Validate values before using them and
never use a request value as a column name. Read docs/user-guide/filters.md first.
```

**Return API output through a transformer**

```text
Using puncoz/laravel-repository, add a Fractal transformer for Post and return it from the
posts endpoints with setTransformer(). Read docs/user-guide/transformers.md first: a list is a
plain array with no "data" key, and a paginated result has its items and a "meta" key in the
same array. Eager load every relation an include reads.
```

**Turn on caching for a repository**

```text
Using puncoz/laravel-repository, make PostRepository cacheable with CacheableInterface and the
CacheableRepository trait. Read docs/user-guide/caching.md first. Then search the codebase for
writes to the posts table that fire no model event — query-builder update() and delete(),
DB::table — and add a flushCache() call after each one. List the ones you found.
```

## Rules for your `AGENTS.md`

```markdown
## Repositories (puncoz/laravel-repository)

- Data access goes through a repository in `app/Repositories`, never through a model in a
  controller. A repository extends `JoBins\LaravelRepository\LaravelRepository`; its contract
  extends `JoBins\LaravelRepository\Contracts\RepositoryInterface`.
- Bind each contract in `config/bindings.php` under `repositories`. Do not bind as a singleton.
- Use only methods listed in the package's `docs/user-guide/api-reference.md`. Do not call
  classes it marks internal.
- `update($data, $id)` takes the data first.
- `find()`, `findByField()` and `update()` throw `ModelNotFoundException`. After catching an
  exception from a repository, resolve a new instance instead of reusing it.
- `orderBy()`, `with()`, `scopeQuery()`, `withTrashed()`, `onlyTrashed()` and `skipCache()`
  apply to the next call only. `filter()`, `setTransformer()` and `setIncludes()` stay until
  reset, and filters apply to `update()` and `delete()` too.
- Never pass a request value as a column or sort-direction name without checking it against an
  allow-list.
- A custom query goes in a repository method built on `$this->makeQueryBuilder(fn () => …)`.
- After a write that fires no model event (`Model::where(...)->update()`, `DB::table()`), call
  `flushCache()` on the cacheable repository of that model.
- With a transformer set, methods return arrays, not models. A paginated result holds the items
  and a `meta` key in one array.
```

## Checking an agent's work

- Does every repository call it wrote exist in the [API reference](api-reference.md)?
- Is any repository instance reused after a `catch`?
- Does any column or direction name come from input?
- If caching is on, is every event-less write followed by `flushCache()`?
