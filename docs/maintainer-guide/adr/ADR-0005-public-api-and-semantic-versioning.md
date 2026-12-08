# ADR-0005 — The public API and semantic versioning

- **Status:** Approved
- **Date:** 2026-12-08
- **Deciders:** Puncoz Nepal
- **Approved by:** Puncoz Nepal
- **Approved on:** 2026-12-08
- **Supersedes:** —
- **Superseded by:** —
- **Documents:** `AGENTS.md` §6; `docs/user-guide/api-reference.md`; `docs/maintainer-guide/release.md`

## Context

The package states that it follows SemVer (`.github/CONTRIBUTING.md`), but nothing says what
its public API is. That matters more here than in most libraries, because applications use the
package by **extending** `LaravelRepository`: its protected `$model`, `makeQueryBuilder()` and
the trait methods are called and overridden from application code. Behaviour is depended on as
much as signatures — which state a call resets, the shape of transformed output, when the
cache is flushed.

## Decision

**The public API is everything an application can reach:**

- the interfaces in `src/Contracts/`;
- `LaravelRepository` and the traits it uses, including their `protected` members;
- `Filterable`, the `CacheableRepository` trait and its optional properties,
  `DataArraySerializer`, `LaravelRepositoryException`, `UnkeyableValueException`;
- the `repository.*` and `bindings.repositories` config keys and their defaults;
- the three command signatures and the files they write;
- observable behaviour: what each method returns and throws, the shape of transformed output,
  which state a terminal call resets and which it keeps, what is cached and when it is
  invalidated;
- the supported PHP and Laravel versions.

**Internal:** `Cache\CacheKey`, `Cache\RepositoryCache`, and the classes under `Fractal\`,
`Providers\` and `Console\`. They may change in any release.

**Versioning.** Semantic Versioning over that API. The bump for each kind of change is the
table in `docs/maintainer-guide/release.md`. A case the table does not settle is asked of the
owner and recorded in the change's ADR.

**Each change to the public API ships its reference.** The ADR for it is accompanied by the
`docs/user-guide/api-reference.md` change: signature, defaults, what is returned and thrown,
and the semver impact.

**The package invariants** in `AGENTS.md` §6 hold for every change; departing from one needs
an ADR that says so.

## Public API and semver impact

None — this ADR changes how work is done and documented; no consumer can observe it.

## Options considered

| Option | Pros | Cons | Verdict |
|---|---|---|---|
| A — Public API includes protected members and behaviour | Matches how the package is actually used; no surprise breaks in subclasses | Less freedom to refactor the traits | Chosen |
| B — Only public methods of the contracts are API | Free internal refactoring | Breaks applications that override or call protected members, which is the documented way to add custom methods | Rejected |
| C — Mark internals with `@internal` or `final` now | Enforced by tooling | Adding `final` or changing visibility is itself a breaking change; needs its own decision and a major version | Deferred |

## Consequences

**Positive**

- A contributor can tell whether a change is breaking before writing it.
- The API reference is the single statement of the contract.

**Negative / accepted trade-offs**

- Renaming or re-typing a protected trait member is a major change.
- Existing behaviours that look like bugs — the state left after an exception, `delete()` on a
  missing id — are part of what applications see, so fixing them is a behaviour change that
  goes through an ADR.
- The assumption that the classes listed as internal are not used by applications has not been
  checked against real consumers. If the owner knows of applications that extend them, this
  list changes before approval.

## Security considerations

None directly. Classifying cache key format as internal lets a key-collision fix ship in a
patch release.

## Implementation notes

- [x] `AGENTS.md` §6.
- [x] `docs/user-guide/api-reference.md` lists the public API and names the internal classes.
- [x] `docs/maintainer-guide/release.md` holds the bump table.

## Docs to update on implementation

- [x] `AGENTS.md`
- [x] `docs/maintainer-guide/adr/index.md`
