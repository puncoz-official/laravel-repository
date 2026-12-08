# Decision records

Architecture Decision Records for `puncoz/laravel-repository`. The workflow is
[ADR-0001](ADR-0001-adr-driven-development-workflow.md) and
[`AGENTS.md` §2](../../../AGENTS.md#2-the-adr-gate--non-negotiable).

## Index

| ADR | Title | Status | Date | Approved |
|---|---|---|---|---|
| [ADR-0001](ADR-0001-adr-driven-development-workflow.md) | ADR-driven development workflow | Approved | 2026-12-08 | Puncoz Nepal, 2026-12-08 |
| [ADR-0002](ADR-0002-living-documentation-in-two-tracks.md) | Living documentation in two tracks | Approved | 2026-12-08 | Puncoz Nepal, 2026-12-08 |
| [ADR-0003](ADR-0003-ask-never-guess.md) | Ask, never guess | Approved | 2026-12-08 | Puncoz Nepal, 2026-12-08 |
| [ADR-0004](ADR-0004-tests-are-part-of-every-change.md) | Tests are part of every change | Approved | 2026-12-08 | Puncoz Nepal, 2026-12-08 |
| [ADR-0005](ADR-0005-public-api-and-semantic-versioning.md) | The public API and semantic versioning | Approved | 2026-12-08 | Puncoz Nepal, 2026-12-08 |
| [ADR-0006](ADR-0006-security-as-a-standing-practice.md) | Security as a standing practice | Approved | 2026-12-08 | Puncoz Nepal, 2026-12-08 |
| [ADR-0007](ADR-0007-support-laravel-12-and-13-on-php-8-2.md) | Support Laravel 12 and 13 on PHP 8.2 and up | Approved | 2026-12-08 | Puncoz Nepal, 2026-12-08 |

The next free number is **0008**.

## Writing one

1. Copy [`docs/_templates/adr.md`](../../_templates/adr.md) to
   `ADR-NNNN-kebab-title.md` here, with the next free number.
2. Fill it in with `Status: Proposed`, and add its row to the index above in the same change.
3. If the change touches the public API, write the
   [`api-reference.md`](../../user-guide/api-reference.md) change with it.
4. Stop, and tell the owner it is ready for review.
5. On the owner's explicit approval, set `Status: Approved`, fill in *Approved by* and
   *Approved on*, update the row — then implement.

## Statuses

| Status | Meaning |
|---|---|
| Proposed | Written, awaiting the owner. Nothing it describes may be built yet. May be edited freely. |
| Approved | In force. The Decision section is never edited again. |
| Rejected | Declined by the owner. Kept, with the reason, so the question is not reopened blind. |
| Superseded | Replaced by a later ADR, named in *Superseded by*. |

## Conventions

- One decision per ADR. The title is a short statement of what is decided.
- The Context states only what is true and can be checked.
- The Options table lists real alternatives with their consequences, and one is marked Chosen.
- The Security considerations section is never omitted.
- An ADR is a record: once approved, it is not kept up to date. The living pages in
  [`docs/`](../../README.md) describe the present.
