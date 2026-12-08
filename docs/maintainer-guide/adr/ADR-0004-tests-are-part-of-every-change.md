# ADR-0004 — Tests are part of every change

- **Status:** Approved
- **Date:** 2026-12-08
- **Deciders:** Puncoz Nepal
- **Approved by:** Puncoz Nepal
- **Approved on:** 2026-12-08
- **Supersedes:** —
- **Superseded by:** —
- **Documents:** `AGENTS.md` §3, §5; `docs/maintainer-guide/development.md`

## Context

The package has a Pest suite on Orchestra Testbench covering the base repository, the cacheable
trait on stores with and without tags, the service provider and the three generator commands,
and CI runs it on every supported PHP and Laravel pair. PHPStan with Larastan runs at level 5.

The suite is what makes supporting five Laravel versions possible: nobody runs them all
locally. It only keeps that value if every change extends it.

## Decision

- A change is not complete without tests for its happy path and its obvious failure paths.
  This holds for small changes.
- A bug fix starts with a test that fails for the bug's reason, then the fix.
- A change to caching is tested on a store with tags (`array`) and one without (`file`).
- A generator change is tested by generating into the sandbox base path and checking that the
  output parses.
- `composer test` and `composer analyse` pass before work is declared complete.
- If something cannot be tested, the ADR or the change description says which part, and what
  was verified instead.
- Lowering the PHPStan level, adding a baseline or an ignore, or removing a test to make a
  change pass is a tooling change and needs its own ADR.

## Public API and semver impact

None — this ADR changes how work is done and documented; no consumer can observe it.

## Options considered

| Option | Pros | Cons | Verdict |
|---|---|---|---|
| A — Tests required in the same change | The matrix keeps meaning; regressions are caught where they are made | More to write per change | Chosen |
| B — Tests encouraged, added later | Faster merges | "Later" does not happen; untested paths break on a Laravel version nobody ran | Rejected |
| C — A coverage percentage gate | A number to enforce | Measures lines, not behaviour; needs a coverage driver in CI, which is not set up | Rejected for now |

## Consequences

**Positive**

- Behaviour on every supported version is checked by CI, not assumed.

**Negative / accepted trade-offs**

- No coverage threshold is enforced; the rule relies on review.

## Security considerations

Tests are how the cache-isolation guarantees are kept (ADR-0006): a change to the cache key or
invalidation adds a test showing that two different callers do not share an entry.

## Implementation notes

- [x] `AGENTS.md` §3 and §5.
- [x] `docs/maintainer-guide/development.md` describes the test layout and conventions.

## Docs to update on implementation

- [x] `AGENTS.md`
- [x] `docs/maintainer-guide/adr/index.md`
