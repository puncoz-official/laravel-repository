# ADR-0002 — Living documentation in two tracks

- **Status:** Approved
- **Date:** 2026-12-08
- **Deciders:** Puncoz Nepal
- **Approved by:** Puncoz Nepal
- **Approved on:** 2026-12-08
- **Supersedes:** —
- **Superseded by:** —
- **Documents:** `docs/README.md`; `docs/user-guide/`; `docs/maintainer-guide/`; `docs/_templates/`; `AGENTS.md` §8

## Context

Until now the package's only documentation was `README.md`. It had grown to hold installation,
a method list, filter and transformer guides, the caching design and the test instructions, and
parts of it no longer matched the code: it listed generator settings as environment variables
the code never reads, gave a default for `interface_subfolder` the code does not use, and
described a file name the `make:filter` command does not produce.

`.gitignore` listed `docs`, so documentation could not be committed, although `.gitattributes`
already excluded `/docs` from the Composer archive.

## Decision

The documentation lives in `docs/`, in two tracks, and is kept current in the same change as
the code.

- **User guide**, `docs/user-guide/` — for people who install the package: getting started, one
  page per feature, configuration, the API reference, limitations.
- **Maintainer guide**, `docs/maintainer-guide/` — for people who change the package:
  architecture, caching internals, development, release, security, and the ADRs in `adr/`.
- `docs/README.md` is the map. `docs/_templates/` holds a starting point for each document
  type.
- `README.md` is the overview shown on Packagist and GitHub. It links into `docs/` instead of
  duplicating it.
- Pages are **snapshots**: they describe the package as it stands. What is no longer true is
  deleted, not annotated. History lives in git, the ADRs and `CHANGELOG.md`. ADRs are the
  exception — an approved ADR is a record.
- **Every example is run before it is written down.**
- **Diagrams are Mermaid fences** in the page. No binary or externally hosted images.
- A change is incomplete until the pages it affects are updated; `AGENTS.md` §8 lists which.
- `docs` is removed from `.gitignore`. `.gitattributes` keeps `/docs` out of the Composer
  archive, so consumers do not download it.

## Public API and semver impact

None — this ADR changes how work is done and documented; no consumer can observe it.

## Options considered

| Option | Pros | Cons | Verdict |
|---|---|---|---|
| A — Markdown in `docs/` in this repository | Changes with the code in one diff; renders on GitHub; no tooling | No search or versioned site | Chosen |
| B — Keep everything in `README.md` | One file | Already too long, and it drifted | Rejected |
| C — A separate documentation site or repository | Search, versions, navigation | A second repository to keep in step; tooling to maintain; out of proportion for one package today | Rejected for now |
| D — GitHub wiki | No files in the repository | Not reviewed with the code; not in the diff | Rejected |

## Consequences

**Positive**

- Documentation is reviewed in the same diff as the code it describes.
- Users and maintainers each have a place that is written for them.

**Negative / accepted trade-offs**

- The guides are not in the installed package; a consumer reads them on GitHub.
- There is one version of the docs, that of the branch being read. A reader on an older
  release reads the tag.
- Moving to a documentation site later is a superseding ADR.

## Security considerations

None — documentation only. The docs must never contain a secret, and `docs/` is excluded from
the Composer archive.

## Implementation notes

- [x] `docs/README.md`, `docs/user-guide/`, `docs/maintainer-guide/`, `docs/_templates/`.
- [x] `README.md` rewritten as an overview that links into `docs/`.
- [x] `docs` removed from `.gitignore`.

## Docs to update on implementation

- [x] `AGENTS.md` §8 and §10
- [x] `docs/maintainer-guide/adr/index.md`
