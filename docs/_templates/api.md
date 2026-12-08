# <Feature> — API

<!-- A section for docs/user-guide/api-reference.md, or a page of its own when a feature is large.
     Delete this comment. -->

- **Related ADRs:** ADR-NNNN

> Snapshot of the package as it stands today. Edit in place; never record what changed.

## `Namespace\ClassName`

One line: what it is, and whether an application extends, implements or calls it.

| Method | Returns | Throws | Lasts |
|---|---|---|---|
| `method(Type $arg = default)` | `Type` — what it is | `ExceptionClass` when … | Next call / Until reset / — |

### `method()`

**Purpose.** One line.

**Parameters**

| Name | Type | Default | Notes |
|---|---|---|---|

**Returns.** The type, and the array form when a transformer is active.

**Throws.** Each exception and its condition.

**State.** What the call resets on the repository, and what it leaves.

**Example** — run it before writing it down.

```php
$repository->method(...);   // → the real result
```

**Notes.** Whether it is cached by `CacheableRepository`, whether model events fire, behaviour
that differs between supported Laravel versions.

## Config keys

| Key | Default | Effect |
|---|---|---|

## Semver

What kind of change to this API is major, minor or patch, where it differs from
`docs/maintainer-guide/release.md`.
