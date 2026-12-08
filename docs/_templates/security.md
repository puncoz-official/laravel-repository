# Security — <feature>

<!-- Copy to docs/maintainer-guide/security-<slug>.md when a feature warrants its own analysis;
     otherwise add its rows to docs/maintainer-guide/security.md. Delete this comment. -->

- **Related ADRs:** ADR-NNNN

> Snapshot of the package as it stands today. Edit in place; never record what changed.

## Attack surface introduced

What this feature adds that did not exist before: arguments that reach a query, data put in the
cache, files written, listeners registered, classes aliased, dependencies, workflow steps.

## Data handled

| Data | Stored where | Sent where |
|---|---|---|

## Threats and controls

| # | Threat | How it would be exploited | Control |
|---|---|---|---|
| T1 | | | |

Say "**Not controlled by the package**" where that is the case, and where the user guide tells
the caller what to do.

## Residual risk

What is knowingly not defended against, and why that is acceptable. Accepted by whom — if that
is unclear, **ask** (ADR-0003).
