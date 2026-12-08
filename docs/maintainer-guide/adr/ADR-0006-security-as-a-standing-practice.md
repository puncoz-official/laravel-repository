# ADR-0006 — Security as a standing practice

- **Status:** Approved
- **Date:** 2026-12-08
- **Deciders:** Puncoz Nepal
- **Approved by:** Puncoz Nepal
- **Approved on:** 2026-12-08
- **Supersedes:** —
- **Superseded by:** —
- **Documents:** `AGENTS.md` §9; `docs/maintainer-guide/security.md`; `docs/_templates/adr.md`; `docs/_templates/security.md`

## Context

The package holds no data and exposes no endpoint, but it runs inside every application that
installs it, with that application's database and cache. Its risks are specific:

- a query built from an argument the caller took from a request;
- a cached result served to a caller it was not computed for — the caching pull request (#9)
  had to handle several such cases (closures reading ambient state, `withDefault`, eager-load
  constraints);
- a wildcard listener on every Eloquent write in the host application;
- generator commands that write files;
- the supply chain: the package's own releases, its dependencies, its CI.

Security review has so far happened in pull request discussion, with no written model to
review against.

## Decision

- `docs/maintainer-guide/security.md` holds the threat model: the attack surface, the data
  handled, each threat with its control, the secrets, workflow permissions and the residual
  risk. It is a living document.
- Every ADR has a **Security considerations** section. "None — this change touches no query, no
  cache entry, no file write and no secret" is a valid answer; an omitted section is not.
- Every change runs the per-change rows of `AGENTS.md` §9 that apply to it.
- Security decisions are never guessed (ADR-0003): a new dependency, a workflow permission,
  who may release, how a vulnerability is disclosed — the owner decides, and it is recorded.
- Standing rules: no secret as a literal anywhere; nothing runs on a consumer's install; the
  Composer archive holds only what consumers need; a query that cannot be keyed exactly is not
  cached; a cache failure never breaks a write; no query value or attribute is logged.
- Vulnerabilities are reported privately as `.github/SECURITY.md` says. An agent never opens a
  public issue about one.

## Public API and semver impact

None — this ADR changes how work is done and documented; no consumer can observe it.

## Options considered

| Option | Pros | Cons | Verdict |
|---|---|---|---|
| A — A written threat model plus a mandatory section in every ADR | Each change is checked against the same list; gaps are written down | A document to keep current | Chosen |
| B — Rely on code review | No documents | Depends on the reviewer remembering every surface; the cache-leak cases show how subtle they are | Rejected |
| C — Automated scanning only | No manual effort | Does not see cache-key collisions or invalidation gaps, which are this package's real risk | Rejected as the only measure |

## Consequences

**Positive**

- The known residual risks are written down for the owner to accept or close.

**Negative / accepted trade-offs**

- The first threat model records several open items rather than fixing them: unchecked column
  names, an unsanitised generator name, workflows without explicit permissions, actions pinned
  by tag. Each is a separate decision.

## Security considerations

This ADR is the security practice. Its residual risks are listed in
`docs/maintainer-guide/security.md`.

## Implementation notes

- [x] `AGENTS.md` §9.
- [x] `docs/maintainer-guide/security.md`.
- [x] The ADR template has a mandatory Security considerations section.

## Docs to update on implementation

- [x] `AGENTS.md`
- [x] `docs/maintainer-guide/adr/index.md`
