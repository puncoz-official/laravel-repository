# ADR-0003 — Ask, never guess

- **Status:** Approved
- **Date:** 2026-12-08
- **Deciders:** Puncoz Nepal
- **Approved by:** Puncoz Nepal
- **Approved on:** 2026-12-08
- **Supersedes:** —
- **Superseded by:** —
- **Documents:** `AGENTS.md` §4

## Context

A library's guesses become its users' dependencies. If an agent or a contributor picks a
plausible default, return shape or reset behaviour and moves on, nothing in the diff shows that
a decision was made, and applications start relying on it at the next release.

Two different kinds of question are easily confused: what the code or the framework *does*,
which can be checked, and what the package *should* do, which only the owner can decide.

The package also runs on five major Laravel versions. Behaviour verified on the one installed
locally is not verified on the others.

## Decision

- A **verifiable** question — what existing code returns, how Eloquent, the cache or Fractal
  behaves, what a config key or workflow does — is answered by checking: run it, read the
  source in `src/` and `vendor/`. It is never asserted from memory and never asked of the owner.
- An **undetermined** question — API naming, a default, behaviour for input the docs do not
  cover, semver classification, which versions to support, scope — is asked of the owner.
- Every question carries the decision in one line, two to four concrete options with their
  consequences, a recommendation listed first with its reason, and what follows from each
  option, including whether it breaks consumers.
- Assumptions are never silent: one that work proceeds on is stated in the response and written
  into the ADR.
- Questions are asked at ADR time. One that surfaces mid-implementation is asked after
  finishing everything that does not depend on it.
- A claim about framework behaviour says which Laravel versions it was checked on.

## Public API and semver impact

None — this ADR changes how work is done and documented; no consumer can observe it.

## Options considered

| Option | Pros | Cons | Verdict |
|---|---|---|---|
| A — Check what is checkable; ask the rest with options | Decisions are the owner's and visible; no time lost asking what can be run | Requires judging which kind a question is | Chosen |
| B — Proceed on the most plausible answer and note it in the pull request | Fast | The note is read after the work is done; plausible wrong answers ship | Rejected |
| C — Ask the owner everything uncertain | Nothing is guessed | Floods the owner with questions the code answers | Rejected |

## Consequences

**Positive**

- API decisions are made once, by the owner, with the alternatives written down.

**Negative / accepted trade-offs**

- Work pauses on a real question until the owner answers.

## Security considerations

Security decisions — a new dependency, a workflow permission, who may release — are always
undetermined questions under this ADR (see ADR-0006).

## Implementation notes

- [x] `AGENTS.md` §4.

## Docs to update on implementation

- [x] `AGENTS.md`
- [x] `docs/maintainer-guide/adr/index.md`
