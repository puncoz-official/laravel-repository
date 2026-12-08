# Release

- **Related ADRs:** [ADR-0005](adr/ADR-0005-public-api-and-semantic-versioning.md)

> Snapshot of the package as it stands today. Edit in place; never record what changed.

## Versioning

The package follows [Semantic Versioning](https://semver.org). A version is a git tag
`vMAJOR.MINOR.PATCH`; `composer.json` holds no version. Packagist serves the versions it finds
as tags in the repository.

### What the public API is

Everything an application can reach
([`user-guide/api-reference.md`](../user-guide/api-reference.md)):

- the interfaces in `src/Contracts/`;
- `LaravelRepository`, including its **`protected`** members, because applications extend it;
- `Filterable`, the `CacheableRepository` trait and its `$cacheMinutes`, `$cacheOnly` and
  `$cacheExcept` properties, `DataArraySerializer`, the two exception classes;
- the `repository.*` and `bindings.repositories` config keys and their defaults;
- the three command signatures and what they write;
- **behaviour**: what a method returns and throws, the shape of transformed output, which state
  a call resets, when the cache is invalidated;
- the supported PHP and Laravel versions.

`Cache\CacheKey`, `Cache\RepositoryCache`, the classes under `Fractal\`, `Providers\` and
`Console\` are internal.

### Which bump

| Change | Bump |
|---|---|
| Remove or rename anything in the public API | **major** |
| Change a signature, a return type, a thrown exception or a default | **major** |
| Add a method to `RepositoryInterface`, `CacheableInterface`, `FilterCriteria` or `SoftDeletedQuerable` — every implementation outside the package breaks | **major** |
| Change the shape of transformed output, or which state a call keeps or resets | **major** |
| Drop a PHP or Laravel version | **major** |
| Raise the minimum of a runtime dependency | **major** if it removes a supported Laravel major or PHP version; otherwise minor |
| Raise a Laravel minimum within a supported major, past releases Composer refuses for a security advisory (ADR-0007) | **Ask the owner** — not yet decided |
| Add a public or protected method to `LaravelRepository` or a trait — it can collide with a method in an application's subclass | **minor**, named in the release notes |
| Add a config key with a default that keeps current behaviour, a command, a command option | **minor** |
| Add support for a new PHP or Laravel version | **minor** |
| Fix a bug so that behaviour matches the documentation | **patch** |
| Fix a bug that applications may be relying on | **Ask the owner** — a fix can be breaking |
| Change the cache key format or prefix handling — existing entries are orphaned and expire | **minor**, named in the release notes |
| Change what a generator writes | **minor** — existing generated files are not affected |
| Docs, tests, CI, internal refactoring with identical behaviour | none |

When a row does not settle it, the classification is a question for the owner, asked with
options ([`AGENTS.md` §4](../../AGENTS.md#4-never-guess--ask)), and recorded in the change's
ADR.

### Commit prefixes

The Conventional Commit prefix states the intended bump: `feat:` minor, `feat!:` or a
`BREAKING CHANGE:` footer major, `fix:` and `perf:` patch, `docs:` `test:` `chore:` `ci:`
`refactor:` none. Release notes are generated from merged pull requests, so a pull request
title should say what changed for a consumer.

## Publishing a version

**Only the owner releases.** An agent never tags, never creates a release and never edits
`CHANGELOG.md`.

1. **Check `main` is green**: the `run-tests` and `PHPStan` workflows pass on the commit to be
   released.
2. **Check the docs**: `README.md`, `docs/user-guide/` and `docs/maintainer-guide/` describe
   the code on that commit; every ADR the release implements is `Approved`.
3. **Pick the version** from the table above, looking at every commit since the last tag:
   `git log v<last>..main --oneline`.
4. **Create a GitHub release** on `main` with a new tag `vX.Y.Z`. Use *Generate release notes*
   and edit them: lead with anything breaking and anything from the "named in the release
   notes" rows.
5. **The `update-changelog` workflow runs** when the release is published. It prepends the
   release's name and notes to `CHANGELOG.md` and commits `Update CHANGELOG` to `main`.
6. **Check Packagist** shows the new version. Packagist updates from a GitHub webhook; if the
   version does not appear, use *Update* on the package's Packagist page.
7. **Pull `main`** to get the changelog commit.

## After a bad release

A published tag is never moved or deleted: Composer caches and lock files already point at it.
Release a higher patch version that fixes or reverts the change, and say so in its notes.
