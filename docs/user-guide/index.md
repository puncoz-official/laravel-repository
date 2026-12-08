# User guide

`puncoz/laravel-repository` puts a repository class between your application and Eloquent. You
write a small class that names a model; the package gives it read and write methods, filters,
scopes, transformers and, if you opt in, a query cache.

## Read in this order

1. [Getting started](getting-started.md) — install it and write the first repository.
2. [Repositories](repositories.md) — every read and write method, and what a call resets.
3. [Filters](filters.md) — turn request input into query constraints.
4. [Transformers](transformers.md) — return arrays shaped for an API instead of models.
5. [Caching](caching.md) — cache reads and let writes invalidate them.

## Look things up

| | |
|---|---|
| [API reference](api-reference.md) | Every public method: signature, return, exceptions |
| [Configuration](configuration.md) | Every config key and its default |
| [Generators](generators.md) | The Artisan commands |
| [Limitations](limitations.md) | Edge cases and workarounds — worth reading once before production |
| [Using an AI coding agent](ai-agents.md) | Prompts and rules for agents that write code against this package |

## Requirements

| | Supported |
|---|---|
| PHP | 8.0 and up |
| Laravel | 9, 10, 11, 12, 13 |
| Fractal | `league/fractal` `^0.20.1`, installed with the package |

## How the pieces fit

```mermaid
flowchart LR
    C[Controller or service] -->|type-hints the contract| R[Your repository]
    R -->|extends| B[LaravelRepository]
    B --> F[Filters]
    B --> S[Scope query]
    B --> E[(Eloquent model)]
    B --> T[Transformer]
    B -.opt-in.-> K[(Cache store)]
```

A call such as `$posts->filter($f)->orderBy('id')->all()` applies the filters, then the scope,
runs the query, resets the query for the next call, and passes the result through the
transformer if one is set.
