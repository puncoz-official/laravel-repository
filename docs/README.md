# Documentation

The documentation of `puncoz/laravel-repository`, in two tracks.

| Track | For | Start at |
|---|---|---|
| **User guide** | People who install the package in a Laravel application | [`user-guide/index.md`](user-guide/index.md) |
| **Maintainer guide** | People who change the package | [`maintainer-guide/index.md`](maintainer-guide/index.md) |

## User guide

| Page | Holds |
|---|---|
| [Getting started](user-guide/getting-started.md) | Requirements, installing, the first repository, binding it |
| [Repositories](user-guide/repositories.md) | Reading, writing, ordering, eager loading, scopes, soft deletes, what a call resets |
| [Filters](user-guide/filters.md) | Filter classes, hooks, plain criteria, removing and skipping filters |
| [Transformers](user-guide/transformers.md) | Fractal transformers, includes, the shape of transformed output |
| [Caching](user-guide/caching.md) | Opting in, what is cached, invalidation, transactions, cache stores |
| [Generators](user-guide/generators.md) | `make:repository`, `make:transformer`, `make:filter` |
| [Configuration](user-guide/configuration.md) | Every config key, its default and what reads it |
| [API reference](user-guide/api-reference.md) | Every public method: signature, return, exceptions |
| [Limitations](user-guide/limitations.md) | Known edge cases, each with a workaround |
| [Using an AI coding agent](user-guide/ai-agents.md) | Prompts to paste, rules for an application's `AGENTS.md` |

## Maintainer guide

| Page | Holds |
|---|---|
| [Architecture](maintainer-guide/architecture.md) | The classes in `src/`, what each is responsible for, how a call flows |
| [Caching internals](maintainer-guide/caching-internals.md) | The cache key, tags and version tokens, invalidation, the races that remain |
| [Development](maintainer-guide/development.md) | Setup, commands, the test layout, static analysis, code style, CI |
| [Release](maintainer-guide/release.md) | What counts as a breaking change, and how a version is published |
| [Security](maintainer-guide/security.md) | The threat model, the controls, the secrets, reporting |
| [Decision records](maintainer-guide/adr/index.md) | The ADRs, and how to write one |

## Conventions

- **Pages are snapshots.** A page describes the package as it stands. What is no longer true
  is deleted, not annotated; git, the ADRs and `CHANGELOG.md` hold the history.
- **Examples are real.** Each one was run before it was written down.
- **Diagrams are Mermaid fences** in the page itself.
- **A new page starts from a template** in [`_templates/`](_templates/): `adr.md`,
  `api.md`, `architecture.md`, `sequence.md`, `security.md`.
- The rules for keeping these pages current are in [`AGENTS.md` §8](../AGENTS.md#8-documentation-duties).
