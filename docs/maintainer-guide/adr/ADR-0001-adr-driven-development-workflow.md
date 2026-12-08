# ADR-0001 — ADR-driven development workflow

- **Status:** Approved
- **Date:** 2026-12-08
- **Deciders:** Puncoz Nepal
- **Approved by:** Puncoz Nepal
- **Approved on:** 2026-12-08
- **Supersedes:** —
- **Superseded by:** —
- **Documents:** `AGENTS.md` §2, §3, §12; `docs/_templates/adr.md`; `docs/maintainer-guide/adr/index.md`

## Context

`puncoz/laravel-repository` is installed into other people's Laravel applications. A change to
a method's behaviour, a default or a return shape reaches every one of them on their next
`composer update`. The repository has had no written rule for when a change needs a decision
before it is built: the caching feature, for example, arrived as a pull request and its design
choices are recorded only in that pull request and its commit messages.

Changes are now made by people and by AI agents. An agent can produce a complete, tested,
plausible change in minutes; without a gate, the first time the owner sees a design decision is
after it is implemented.

## Decision

Every feature and functional change starts with an Architecture Decision Record, and no
implementation begins before the repository owner approves it.

- ADRs live in `docs/maintainer-guide/adr/`, named `ADR-NNNN-kebab-title.md`, numbered in
  sequence, and are listed in `index.md` in the same folder.
- An ADR is written from `docs/_templates/adr.md` with `Status: Proposed` and indexed at once.
- The author stops there and tells the owner it is ready. Feedback is applied in place.
- Only on the owner's explicit approval does the status become `Approved`, with who and when.
  Implementation follows, covering the ADR's whole scope in one pass.
- An approved ADR's Decision section is never edited. A change of mind is a new ADR that
  supersedes it, with both files cross-linked.
- Which changes need an ADR is the table in `AGENTS.md` §2. When unsure, it needs one.
- Agents do not commit, push, tag or release. They leave the work in the working tree and
  propose a commit message; the owner reviews and commits.
- Installed agent skills are advisory. They set method; they never grant a permission this
  workflow withholds. A skill whose workflow ends in "implement" ends here at `Proposed`; one
  that ends in "commit" ends at a proposed commit message.

## Public API and semver impact

None — this ADR changes how work is done and documented; no consumer can observe it.

## Options considered

| Option | Pros | Cons | Verdict |
|---|---|---|---|
| A — ADR before every functional change, owner approves | Decisions are seen before they cost anything; a written record of why | Slower for small features | Chosen |
| B — Pull request review only | No extra document | Design is reviewed after it is built; nothing records the alternatives | Rejected |
| C — ADRs only for "large" changes | Less writing | "Large" is judged by the author, which is the judgement the gate exists to remove | Rejected |

## Consequences

**Positive**

- The owner decides API and behaviour questions before code exists.
- Every non-trivial behaviour has a document that says why.

**Negative / accepted trade-offs**

- A small feature needs a short ADR and a wait for approval.
- Bug fixes that restore documented behaviour are exempt, so the line between a fix and a
  behaviour change must be judged; when unclear it is treated as a change.

## Security considerations

None directly — this ADR changes process, not code. It is what makes the security section of
every later ADR mandatory (ADR-0006).

## Implementation notes

- [x] `AGENTS.md` §2, §3 and §12 state the workflow.
- [x] `docs/_templates/adr.md` exists.
- [x] `docs/maintainer-guide/adr/index.md` lists every ADR.

## Docs to update on implementation

- [x] `AGENTS.md`
- [x] `docs/maintainer-guide/adr/index.md`
