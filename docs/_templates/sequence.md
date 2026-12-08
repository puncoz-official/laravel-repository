# Sequence — <flow name>

<!-- Copy to docs/maintainer-guide/<slug>.md, or use as a section of an existing page.
     Delete this comment. -->

- **Related ADRs:** ADR-NNNN

> Snapshot of the package as it stands today. Edit in place; never record what changed.

## Trigger

What starts this flow, and the preconditions that must hold.

## Diagram

```mermaid
sequenceDiagram
    participant C as Caller
    participant R as Repository
    C->>R: method()
    R-->>C: result
```

Checked against `src/path/to/File.php`.

## Failure paths

| Step | Failure | Behaviour | State left on the repository |
|---|---|---|---|

## Post-conditions

What is true once the flow completes: what was queried, cached or invalidated, and what state
the repository is in.
