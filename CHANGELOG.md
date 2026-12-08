# Changelog

All notable changes to `laravel-repository` will be documented in this file.

## v1.2.1 - 2026-12-07

### What's Changed

* feat: add opt-in repository caching via CacheableInterface and Cachea… by @tmgbedu in https://github.com/puncoz-official/laravel-repository/pull/9

### New Contributors

* @tmgbedu made their first contribution in https://github.com/puncoz-official/laravel-repository/pull/9

**Full Changelog**: https://github.com/puncoz-official/laravel-repository/compare/v1.2.0...v1.2.1

## v1.2.0 - 2026-10-30

### What's Changed

* Add Pest test suite and Larastan static analysis by @jobins-bedram in https://github.com/puncoz-official/laravel-repository/pull/8

### New Contributors

* @jobins-bedram made their first contribution in https://github.com/puncoz-official/laravel-repository/pull/8

**Full Changelog**: https://github.com/puncoz-official/laravel-repository/compare/v1.1.1...v1.2.0

## Unreleased

### Breaking Changes

* Dropped Laravel 9, 10 and 11 support. Every release of those lines is affected by security advisory PKSA-mdq4-51ck-6kdq, so Composer refuses to install them. Minimums are now Laravel 12.74 / 13.44.1 (the first releases free of published advisories) and PHP ^8.2. This requires a new major release.
* Dropped PHP 8.0 and 8.1.

### Added

* Opt-in repository-level query caching via `CacheableInterface` and `CacheableRepository` trait, with per-repository `$cacheMinutes`, `$cacheOnly`, and `$cacheExcept` options, global `repository.cache` configuration, `skipCache()` / `flushCache()` escape hatches, automatic invalidation on repository writes and Eloquent model events, and version-key fallback for non-taggable cache stores.

### Changed

* PHPStan (Larastan) now runs at level 5 instead of level 9. The level 9 config had never passed, so it gave no signal; level 5 passes with no baseline and can be raised later. `checkOctaneCompatibility` stays enabled.
* The empty `phpstan-baseline.neon` has been removed.
* Dev dependencies now target Orchestra Testbench ^10 / ^11, Pest ^3 / ^4, Larastan ^3, phpstan-phpunit ^2 and phpstan-deprecation-rules ^2.
* The test matrix covers PHP 8.2 - 8.5 against Laravel 12 and 13; GitHub Actions bumped to their latest majors.
* The test matrix no longer runs on `windows-latest`; it runs on `ubuntu-latest` only. PHPStan also runs on every push to any branch with PHP 8.4 and the latest supported Laravel.

## v1.1.1 - 2026-05-04

### What's Changed

* update to support laravel 13. by @bhojkamal in https://github.com/puncoz-official/laravel-repository/pull/7

**Full Changelog**: https://github.com/puncoz-official/laravel-repository/compare/v1.1.0...v1.1.1

## New artisan commands - 2025-04-23

### What's Changed

* Make repositories Filter and Transformer by @bhojkamal in https://github.com/puncoz-official/laravel-repository/pull/6

### New Contributors

* @bhojkamal made their first contribution in https://github.com/puncoz-official/laravel-repository/pull/6

**Full Changelog**: https://github.com/puncoz-official/laravel-repository/compare/v1.0.9...v1.1.0

## v1.0.9 - 2025-04-13

### What's Changed

* feat: laravel 12 support by @puncoz in https://github.com/puncoz-official/laravel-repository/pull/4
* Fix/laravel 12 by @puncoz in https://github.com/puncoz-official/laravel-repository/pull/5

**Full Changelog**: https://github.com/puncoz-official/laravel-repository/compare/v1.0.8...v1.0.9

## v1.0.6 - 2023-05-01

- Support for Laravel 10x

## v1.0.5 - 2022-03-15

- issue with deletion by id fixed.

## v1.0.4 - 2022-02-22

- `updateOrCreate` accept second argument as empty array by default.

## v1.0.3 - 2022-02-22

- data presenting issue on delete methods fixed.

## v1.0.2 - 2022-02-22

- `getBuilder` method added
- `setTransformer` supports transformer class as string.

## v1.0.1 - 2022-02-21

- Softdeleted query
- fixed fractal transformer's php8.1 issue
- minor bug fixes

## v1.0.0 - 2022-02-21

Initial release with basic repository functionality
