# Changelog

All notable changes to `puncoz/laravel-repository` are documented in the repository's [CHANGELOG.md](https://github.com/puncoz-official/laravel-repository/blob/main/CHANGELOG.md) and [GitHub Releases](https://github.com/puncoz-official/laravel-repository/releases).

## Recent Highlights

### v1.2.1 — 2026-12-07

- Added opt-in repository-level query caching via `CacheableInterface` and `CacheableRepository`, including `$cacheMinutes`, `$cacheOnly`, `$cacheExcept`, `repository.cache.*` configuration, `skipCache()` / `flushCache()`, automatic invalidation on writes and Eloquent model events, transaction safety, and tag/version-key store support ([PR #9](https://github.com/puncoz-official/laravel-repository/pull/9)).

### v1.2.0 — 2026-10-30

- Added Pest test suite and Larastan static analysis in CI ([PR #8](https://github.com/puncoz-official/laravel-repository/pull/8)).

### v1.1.1 — 2026-05-04

- Added Laravel 13 support ([PR #7](https://github.com/puncoz-official/laravel-repository/pull/7)).

### v1.1.0 — 2025-04-23

- Added `make:repository`, `make:filter`, and `make:transformer` Artisan commands ([PR #6](https://github.com/puncoz-official/laravel-repository/pull/6)).

### v1.0.9 — 2025-04-13

- Added Laravel 12 support ([PR #4](https://github.com/puncoz-official/laravel-repository/pull/4), [PR #5](https://github.com/puncoz-official/laravel-repository/pull/5)).

For the complete release history back to `v1.0.0`, see [CHANGELOG.md on GitHub](https://github.com/puncoz-official/laravel-repository/blob/main/CHANGELOG.md).
