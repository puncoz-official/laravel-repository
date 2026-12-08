# Security

- **Related ADRs:** [ADR-0006](adr/ADR-0006-security-as-a-standing-practice.md)

> Snapshot of the package as it stands today. Edit in place; never record what changed.

## Reporting

A vulnerability is reported privately, as [`.github/SECURITY.md`](../../.github/SECURITY.md)
says — never in a public issue or pull request. The owner decides how it is fixed and
disclosed.

## Attack surface

The package runs inside the application that installs it, with that application's database
and cache credentials. It has no endpoint, no storage and no credentials of its own.

| Surface | What it is |
|---|---|
| Query building | Method arguments become Eloquent `where`, `orderBy`, `whereIn`, `whereBetween` clauses |
| Filters | `Filterable` calls a method chosen by an array key, usually from request input |
| Cache | Query results are serialised into the application's cache store and served to later callers |
| Model-event listener | A wildcard listener runs on every Eloquent write in the application |
| Generators | Three console commands write PHP files under the application's base path |
| Fractal aliases | Two Fractal classes are replaced application-wide |
| Supply chain | The package and its three runtime dependencies are installed into every consumer |
| CI | Workflows with `contents: write`, one on `pull_request_target` |

## Data handled

| Data | Stored where | Sent where |
|---|---|---|
| Model rows returned by cached reads, or their transformed arrays | The application's configured cache store, for `cache.minutes` | Nowhere else |
| Version tokens and tracked markers | The same cache store | Nowhere else |
| Model class name, table name and exception message, on a failed invalidation | The application's log | Nowhere else |

The package classifies none of this: a cached row is as sensitive as the model it came from.
Applications that cache sensitive models need a cache store as protected as their database.

## Threats and controls

| # | Threat | How it would be exploited | Control |
|---|---|---|---|
| T1 | SQL injection through a value | A request value passed to `find`, `getWhere`, a filter | Values reach the database only as Eloquent bindings. No method builds SQL by concatenation. |
| T2 | SQL injection through a column or direction name | A request value passed as `$field`, `$column` or `$direction` | **Not controlled by the package.** Names go to Eloquent as given. The user guide tells callers to allow-list them ([limitations](../user-guide/limitations.md#column-and-direction-names-are-not-checked)). |
| T3 | Calling an unintended method through a filter key | A crafted key in the filter array | `Filterable` only calls a method named `<camelCaseKey>Filter` that exists on the filter class. `preHook`, `postHook` and `apply` cannot be reached: none ends in `Filter`. |
| T4 | One caller served another caller's cached rows | Two queries that differ only in something left out of the key — a captured variable, a `withDefault`, an include | The key covers the compiled SQL, bindings, eager-load constraints by their resulting SQL, relation state, page, path and transformer state. A query that cannot be keyed exactly is not cached ([caching internals](caching-internals.md#what-cannot-be-keyed)). |
| T5 | Stale data after a write | A write that does not invalidate | Repository writes and Eloquent model events flush by model and table, including related ones. Event-less mass writes are documented as the caller's to flush. |
| T6 | Uncommitted data cached | A read inside a transaction that later rolls back | Reads bypass the cache while a transaction is open; invalidation runs after commit. |
| T7 | Cache poisoning or object injection | Someone with write access to the cache store plants a serialised payload | **Not controlled by the package.** Laravel unserialises cache values; the cache store must be trusted. |
| T8 | A cache outage breaks writes | The invalidation listener throws inside a model save | Every invalidation failure is caught, logged and swallowed. |
| T9 | A generator writes outside the application | A crafted `name` argument such as `../../x` | **Partly controlled.** The commands are console-only and run by a developer. The name is not checked for `..`; a path-traversing name writes where the developer's own shell could. |
| T10 | Sensitive values in logs | The invalidation warning | It logs the model class, the table and the exception message — no query values and no attributes. |
| T11 | A compromised dependency | A malicious release of a dependency | Three runtime dependencies, each from Laravel or The PHP League. A new one needs an ADR. |
| T12 | Code running on install | A Composer script hook | `composer.json` `scripts` holds only `analyse`, `test` and `test-coverage`, none bound to a Composer event. |
| T13 | A compromised release | A tag pushed by someone other than the owner | Only the owner releases. Who else has write access to the repository, and whether tags are protected, is the owner's to record here. |
| T14 | A workflow abused from a fork | A pull request that changes code run with a write token | `dependabot-auto-merge.yml` runs on `pull_request_target` but only for the Dependabot actor, and checks out no code. `php-cs-fixer.yml` and `update-changelog.yml` run on `push` and `release`, which a fork cannot trigger in this repository. |

## Secrets

| Secret | Used by | Where it lives |
|---|---|---|
| `GITHUB_TOKEN` | `dependabot-auto-merge.yml`, `php-cs-fixer.yml`, `update-changelog.yml` | Provided by GitHub Actions per run |

No other secret is used. The tests need none. No secret is ever written as a literal in
source, config, a workflow, a comment or a test.

## Workflow permissions

| Workflow | `permissions` |
|---|---|
| `run-tests.yml`, `phpstan.yml` | Not set — the repository default applies |
| `php-cs-fixer.yml`, `update-changelog.yml` | `contents: write`, to push the fix or the changelog |
| `dependabot-auto-merge.yml` | `contents: write`, `pull-requests: write` |

Third-party actions are referenced by version tag, not by commit SHA.

## Per-change check

The rows to run for a change are in
[`AGENTS.md` §9](../../AGENTS.md#9-security-and-supply-chain). In short: values stay bound,
everything that changes a result changes the cache key, every write path invalidates, generators
stay under the base path, `composer.json` gains nothing that runs on install, workflows keep
least permission, and logs carry no values.

## Residual risk

Knowingly not defended against, for the owner to accept or change by ADR:

- column and direction names are the caller's responsibility (T2);
- the cache store is trusted (T7);
- the generator `name` argument is not sanitised (T9);
- the two cache consistency windows ([caching internals](caching-internals.md#the-races-that-remain));
- workflows without an explicit `permissions` block, and actions pinned by tag rather than SHA.
