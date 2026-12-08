# ADR-NNNN — <short imperative title>

<!-- Copy to docs/maintainer-guide/adr/ADR-NNNN-kebab-title.md, add its row to adr/index.md, and delete this comment. -->

- **Status:** Proposed
- **Date:** YYYY-MM-DD
- **Deciders:** Puncoz Nepal
- **Approved by:** —
- **Approved on:** —
- **Supersedes:** —
- **Superseded by:** —
- **Documents:** `docs/user-guide/api-reference.md`, `docs/user-guide/<page>.md`, … (the living
  pages this decision creates or changes — see ADR-0002)

## Context

What problem are we solving? What forces, constraints and facts about the current code make
this decision necessary *now*? State only what is true and verifiable. Say which Laravel and
PHP versions any claim about framework behaviour was checked on.

## Decision

The decision, stated plainly and in the present tense ("We use X", "Y lives in Z"). Include the
concrete shape of the change: classes, method signatures, config keys and defaults, commands.

## Public API and semver impact

For each affected member of the public API (ADR-0005): its signature, defaults, what it
returns and throws, and an example. State the bump — major, minor, patch or none — and why.
Write "None — no consumer can observe this change" when that is true.

## Options considered

| Option | Pros | Cons | Verdict |
|---|---|---|---|
| A — <name> | | | Chosen / Rejected |
| B — <name> | | | Chosen / Rejected |

## Consequences

**Positive**

- …

**Negative / accepted trade-offs**

- …

## Security considerations

Mandatory — never omit this section (ADR-0006). For a change with no security surface, "None —
this change touches no query, no cache entry, no file write and no secret" is a valid answer;
an omitted section is indistinguishable from not having thought about it.

Where there is a surface, state: which input reaches a query and how it is bound, what goes
into the cache and what keys and invalidates it, what is written to disk or to a log, and what
residual risk is accepted.

## Implementation notes

What actually changes in the repository once this is approved. Keep this list checkable — it is
the scope of the implementation that follows the approval.

- [ ] …
- [ ] Tests — the happy path **and** the obvious failure paths (ADR-0004). If some part cannot
      be tested, say which, and say what was verified instead.
- [ ] `composer test` and `composer analyse` pass.

## Docs to update on implementation

Living pages are snapshots of the package as it stands — edit them in place, never as a log of
what changed (ADR-0002). Delete anything in them that is no longer true.

- [ ] `docs/user-guide/api-reference.md` — if the public API changed
- [ ] `docs/user-guide/<feature>.md` · `configuration.md` · `generators.md` · `limitations.md` —
      whichever the change requires
- [ ] `docs/maintainer-guide/architecture.md` · `caching-internals.md` · `development.md` ·
      `release.md` · `security.md` — whichever the change requires
- [ ] `README.md` — if the overview, the feature list or the API tables changed
- [ ] `AGENTS.md` — if a rule, an invariant, a command or the repository map changed
- [ ] `docs/maintainer-guide/adr/index.md` — index row and status
