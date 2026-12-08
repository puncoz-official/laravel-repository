# laravel-repository — working agreement

This file governs how work is done in this repository, by humans and by AI agents alike.
`CLAUDE.md` imports it, so it applies to every Claude Code session.

Read this file **before** touching anything. If a change alters how work is done here,
updating this file is part of that change.

> **Status.** The working agreement is set out in ADR-0001 to ADR-0007, all **Approved** by the
> owner on 2026-12-08. Where two of them disagree, the newer one holds.

## 1. What this project is

**`puncoz/laravel-repository`** is a Composer package, published on Packagist, that implements
the Repository pattern for Laravel on top of Eloquent. An application extends
`JoBins\LaravelRepository\LaravelRepository`, names its model, and gets read and write methods,
filter criteria, one-shot query scopes, soft-delete scopes, output transformation through
[Fractal](https://fractal.thephpleague.com) and opt-in query caching with automatic
invalidation. Three Artisan commands generate repositories, transformers and filters.

It supports PHP `^8.2` and Laravel 12.74+ and 13.44.1+ (`composer.json`,
[ADR-0007](docs/maintainer-guide/adr/ADR-0007-support-laravel-12-and-13-on-php-8-2.md)), and CI tests every supported
pair (`.github/workflows/run-tests.yml`).

- The overview, installation and examples for consumers are in [`README.md`](README.md).
- **The documentation lives in [`docs/`](docs/README.md)**, in two tracks: the
  [User guide](docs/user-guide/index.md) for people who install the package, and the
  [Maintainer guide](docs/maintainer-guide/index.md) for people who change it. In this file a
  path that starts with `user-guide/` or `maintainer-guide/` is relative to `docs/`.
- The **public API** is the product. Its reference is
  [`user-guide/api-reference.md`](docs/user-guide/api-reference.md); its known limitations are
  in [`user-guide/limitations.md`](docs/user-guide/limitations.md).

## 2. The ADR gate — non-negotiable

**Every feature and functional change starts with an ADR, and no implementation begins before
the repository owner approves it.** The full decision is
[ADR-0001](docs/maintainer-guide/adr/ADR-0001-adr-driven-development-workflow.md).

### Workflow

1. **Propose.** Write the ADR from [`docs/_templates/adr.md`](docs/_templates/adr.md) with the
   next free number, `Status: Proposed`, and add its row to
   [`maintainer-guide/adr/index.md`](docs/maintainer-guide/adr/index.md) straight away. If the
   change touches the public API, write its `user-guide/api-reference.md` change in the same
   change (ADR-0005).
2. **Stop.** Do not write package code. Tell the owner the ADR, and its API reference if it has
   one, are ready for review.
3. **Revise** in place while the owner has feedback — status stays `Proposed`.
4. **On explicit approval only:** mark it `Approved`, with who and when, update the index row,
   *then* implement.
5. **Never** edit an approved ADR's Decision section. Supersede it with a new ADR and
   cross-link both files.

### Does my change need an ADR?

| Change | ADR? |
|---|---|
| New public or protected method, class, interface, trait, config key, command or command option | **Yes** |
| Changed signature, default, return type or thrown exception of anything in the public API (§6.1) | **Yes** |
| Changed **behaviour** a consumer can observe — what a method returns, which state survives a call, what a generator writes, what is cached or when it is invalidated | **Yes** |
| A change to the cache key format, tags, version keys or the configured key prefix | **Yes** |
| New dependency (runtime *or* dev), or a change to a version constraint in `composer.json` | **Yes** |
| Adding or dropping a supported PHP or Laravel version | **Yes** |
| A change to test, static-analysis, code-style, CI or release tooling | **Yes** |
| Changing something an approved ADR already decided | **Yes — superseding ADR** |
| Departing from a package invariant (§6) | **Yes** |
| Cross-cutting conventions (layout, naming, error handling, comments) | **Yes** |
| Bug fix restoring documented behaviour, no behaviour change beyond the bug | No |
| Tests only, typos, comments, documentation that describes existing behaviour | No |
| A Dependabot minor or patch update of a dev dependency or a GitHub Action | No |

Unclear which side the change falls on? It needs an ADR.

## 3. Execution rules

- **Never commit.** No `git commit`, no `git push`, no rebase, no history rewriting, no branch
  switching, no tags. Leave every change in the working tree — the owner reviews the whole set
  and commits by hand. Reading git state (`status`, `diff`, `log`) is fine. When work is done,
  **propose** a Conventional Commit message (§5) for the owner to use.
- **Never release.** No tags, no GitHub releases, no edits to `CHANGELOG.md`: the
  `update-changelog` workflow writes the changelog from the release notes when the owner
  publishes a release ([`maintainer-guide/release.md`](docs/maintainer-guide/release.md)).
- **Don't stop for per-change review.** Once an ADR is approved, carry out *all* the work it
  covers, end to end. The owner reviews the finished set, not each step.
- **Keep docs in the same change.** An implementation is incomplete until `AGENTS.md`,
  `README.md`, `user-guide/` and the affected `maintainer-guide/` pages reflect it (§8).
- **Keep tests in the same change.** A change is not complete without tests for its happy path
  and its obvious failure paths — small changes included
  ([ADR-0004](docs/maintainer-guide/adr/ADR-0004-tests-are-part-of-every-change.md)). A bug fix
  starts with a test that fails for the bug's reason.
- **Never edit `vendor/`, `build/` or `coverage/`.** They are generated and git-ignored.
  `composer.lock` is git-ignored too: this is a library, and CI resolves dependencies fresh.
- **`sample/` is reference material** copied from another project. It is not part of this
  package, is left out of the Composer archive (`.gitattributes`), and is not edited.
- **Use the skills — they do not outrank this file.** See §12.
- **Never guess — ask.** See §4.
- **Report honestly.** If something is blocked, unverified, or skipped, say so plainly,
  including anything taken on trust because it could not be checked.

## 4. Never guess — ask

[ADR-0003](docs/maintainer-guide/adr/ADR-0003-ask-never-guess.md). Picking something plausible
and moving on is the failure mode this rule exists to stop: the assumption looks finished, gives
no signal it was made, and is found late. In a library a plausible wrong guess — a default, a
return shape, which state a call resets — ships to every application and becomes something they
depend on.

**First, decide which kind of question it is.**

| The question is… | Response |
|---|---|
| **Verifiable** — what existing code returns, how Eloquent, the cache store or Fractal behaves in an installed version, what a config key sets, what a workflow runs | **Go and check.** Run it in a test, read the source in `src/` and `vendor/`. Never assert from memory what can be run — and don't ask the owner either. |
| **Undetermined** — API naming, a default value, what a method should do with input the docs do not cover, semver classification, which PHP or Laravel versions to support, scope | **Ask.** |

If it is unclear which it is, check first; what survives checking is a real question.

Laravel behaves differently across its supported major versions. "It works on the version
installed here" is not verification for the others: check the framework source for each, or
say which versions were not checked.

**Every question carries:**

1. The decision in one line, and why the code and the docs cannot settle it.
2. **Two to four concrete options**, each with its actual consequence — not the same idea
   reworded. Show the code a consumer would write under each.
3. **A recommendation, listed first and marked as such**, with the reason.
4. What follows from each: what gets built, what it costs, what it forecloses — including
   whether it is a breaking change for consumers.

The owner should be able to answer by picking, not by writing a specification. Ask with
selectable options where the tool allows it.

**Assumptions are never silent.** If work proceeds on an assumption, state it explicitly in the
response and write it into the ADR where it shapes the design. An assumption that lives only in
the code is a guess.

**Ask at ADR time.** Most of these questions belong in the ADR's *Options considered* table,
before anything is built. If one surfaces mid-implementation: finish everything that does not
depend on the answer, then ask.

## 5. Stack and commands

| Concern | What is used | Where it is set |
|---|---|---|
| Language | PHP `^8.2` | `composer.json` |
| Framework | `illuminate/database` and `illuminate/support` `^12.74\|^13.44.1` | `composer.json` |
| Transformation | `league/fractal` `^0.20.1` | `composer.json` |
| Tests | Pest on Orchestra Testbench, in-memory SQLite | `phpunit.xml.dist`, `tests/TestCase.php` |
| Static analysis | PHPStan with Larastan, level 5, Octane check on | `phpstan.neon.dist` |
| Code style | PHP CS Fixer, `@PSR12` plus the rules in the config | `.php_cs.dist.php` |
| CI | GitHub Actions | `.github/workflows/` |
| Dependency updates | Dependabot, weekly, Composer and Actions | `.github/dependabot.yml` |

The detail, including what each workflow does, is in
[`maintainer-guide/development.md`](docs/maintainer-guide/development.md).

- **Read the installed code, not recall.** Check `vendor/laravel/framework/` and
  `vendor/league/fractal/` before asserting how they behave.
- **`src/` must run on PHP 8.2.** No typed class constants, `json_validate()`, property hooks,
  or anything else from 8.3 and later. The local PHP is usually newer than the lowest one CI
  tests.

### Commands

| Task | Command |
|---|---|
| Install | `composer install` |
| Test | `composer test` |
| Test with coverage (needs Xdebug or PCOV) | `composer test-coverage` |
| Static analysis | `composer analyse` |
| Code style | `php-cs-fixer fix --config=.php_cs.dist.php --allow-risky=yes` — PHP CS Fixer is not a dev dependency; CI runs it on every push that touches a `.php` file and commits the fixes |
| Without a local PHP | `./composer <args>` and `./php <args>` run Composer and PHP 8.2 in Docker |
| Add a dependency | `composer require [--dev] <pkg>` — **requires an approved ADR first** |

Run `composer test` and `composer analyse` before declaring work complete.

### Commit messages (proposed by agents, made by the owner)

[Conventional Commits](https://www.conventionalcommits.org). The prefix carries the semver
intent ([`maintainer-guide/release.md`](docs/maintainer-guide/release.md)):

| Prefix | Bump | Use for |
|---|---|---|
| `feat:` | minor | New method, option, config key or command |
| `feat!:` / `BREAKING CHANGE:` footer | major | Anything removed or renamed, a changed signature, default or observable behaviour |
| `fix:` | patch | Bug fix with no change beyond the bug |
| `perf:` | patch | Faster, same behaviour |
| `docs:` `test:` `chore:` `ci:` `refactor:` | none | Docs, tests, tooling, CI, internal restructuring with identical behaviour |

## 6. Package invariants

These hold for every change. Departing from one needs an ADR that says so
([ADR-0005](docs/maintainer-guide/adr/ADR-0005-public-api-and-semantic-versioning.md)).

1. **The public API is everything an application can reach.** That is the four contracts in
   `src/Contracts/`, `LaravelRepository` and the traits it uses, `Filterable`, the
   `CacheableRepository` trait, the two exceptions, the `repository.*` and
   `bindings.repositories` config keys, the three command signatures, and the files the
   commands write. Applications **extend** `LaravelRepository`, so its `protected` properties
   and methods are public API too.
2. **The state a call leaves behind is part of the contract.** A terminal call resets the query
   builder and the scope query; filters, the transformer, its includes and the skip-transformer
   flag stay until they are changed. Applications rely on both halves.
3. **Caching is opt-in and invisible to those who do not opt in.** A repository without
   `CacheableRepository` never reads or writes a cache entry.
4. **A cache failure never breaks a write.** Invalidation errors are logged and swallowed. A
   query whose cache key cannot be built deterministically is run uncached, never cached under
   an approximate key.
5. **No stale read is cached on purpose.** Reads inside an open transaction bypass the cache,
   and invalidation waits for the commit.
6. **No mutable static state.** The package runs under Laravel Octane; PHPStan checks it.
7. **Three runtime dependencies**: `illuminate/database`, `illuminate/support`,
   `league/fractal`. Nothing in `src/` imports anything else from outside PHP and Laravel.
8. **No I/O of its own.** The package reaches the database through Eloquent and the cache
   through Laravel's cache manager. It makes no network call and reads no environment variable;
   it reads `config()` only. The generator commands write only under the application's base
   path.
9. **Every supported pair works.** A change is correct only if it holds on every PHP and
   Laravel pair in the CI matrix.

## 7. Code style

**Comments explain *why*. The code explains *what*. If the code is self-explanatory, write no
comment at all.** A comment earns its place when it records a reason the code cannot show: a
framework quirk, a version difference, a constraint from an ADR.

- **Formatting is PHP CS Fixer's**, from `.php_cs.dist.php`: `@PSR12`, short arrays, imports
  sorted alphabetically with unused ones removed, a blank line before `return`, `throw` and
  `try`, trailing commas in multiline lists. Do not hand-format against it.
- **Types go in the signature.** Parameters, returns and properties are typed natively. A
  docblock is added only for what PHP cannot express: `@throws`, array shapes and generics.
- **Public methods that configure the repository return `self`** so calls chain.
- **Errors are exceptions.** Package failures throw `LaravelRepositoryException` or a subclass;
  a missing record throws Eloquent's `ModelNotFoundException`.
- **Existing code is not rewritten to match** unless the change already touches it.

## 8. Documentation duties

[ADR-0002](docs/maintainer-guide/adr/ADR-0002-living-documentation-in-two-tracks.md). The map of
what lives where is [`docs/README.md`](docs/README.md).

| Track | Folder | For | Holds |
|---|---|---|---|
| User guide | `docs/user-guide/` | People who install the package | Getting started, one page per feature, configuration, the API reference, limitations |
| Maintainer guide | `docs/maintainer-guide/` | People who change the package | Architecture, caching internals, development, release, security, the ADRs |

### Which documents a change needs

| The change… | Update |
|---|---|
| Adds or changes anything in the public API | `user-guide/api-reference.md`, the feature's page in `user-guide/`, and `README.md` if it lists it |
| Adds or changes a config key | `user-guide/configuration.md` |
| Changes what a generator writes | `user-guide/generators.md` |
| Changes caching behaviour | `user-guide/caching.md` and `maintainer-guide/caching-internals.md` |
| Removes or adds a known limitation | `user-guide/limitations.md` |
| Moves or adds a class in `src/` | `maintainer-guide/architecture.md` and §10 of this file |
| Changes tooling, CI or the release steps | `maintainer-guide/development.md` or `maintainer-guide/release.md`, and §5 of this file |
| Changes what the package can reach or store | `maintainer-guide/security.md` |
| Is decided by an ADR | `maintainer-guide/adr/index.md` |

A new kind of page starts from its template in [`docs/_templates/`](docs/_templates/).

### Living documents are snapshots, not changelogs

No revision tables. No "previously X, now Y". No strikethrough, no "new in v1.3". **What is no
longer true is deleted, not annotated.** Anyone opening a page sees the current package and
nothing else — git, the ADRs and `CHANGELOG.md` hold the history. ADRs are the exception: an
approved ADR is a record and is never rewritten.

**Every example is real.** Run it — in a test or against Testbench — before writing it down.
An example that does not match the code is a bug in the docs.

**Every diagram is a Mermaid fence** in the page itself. No binary or externally hosted images.

## 9. Security and supply chain

[ADR-0006](docs/maintainer-guide/adr/ADR-0006-security-as-a-standing-practice.md). This package
holds no data of its own and makes no network call. Its risk is **what it can do inside every
application that installs it**: a compromised release or dependency, a query built from
unchecked input, a cache entry served to the wrong caller, or a generator that writes outside
the application. The full analysis is
[`maintainer-guide/security.md`](docs/maintainer-guide/security.md).

### Never guess at a security decision

Whether to add a dependency, which workflow gets which permission, who may release — **the owner
decides, and it is recorded** (§4).

### Per-change check

| If the change touches… | Check |
|---|---|
| A query built from a method argument | Values go through Eloquent bindings. A column or direction name is never taken from a value the package cannot see the origin of without the docs saying the caller must validate it. |
| The cache key | Everything that changes the result changes the key: arguments, filters, scopes, eager loads, page, transformer. If a part cannot be keyed, the read is not cached. |
| Cache invalidation | A write to a model, or to a model a cached query reads through `with` or a join, invalidates that query — on taggable and non-taggable stores. |
| A generator command | It writes only under `base_path()`, and the name argument cannot leave it. |
| `composer.json` | No new dependency without an ADR. No `scripts` entry that runs on a consumer's install. |
| A workflow | Least `permissions`. No secret is echoed. `pull_request_target` never checks out and runs code from the pull request. |
| Logging | No query value or model attribute is logged. |

### Principles that hold regardless of tooling

- **No secret is ever a string literal** — not in source, config, workflows, comments or tests.
- **The Composer archive contains only what consumers need**: `.gitattributes` leaves out
  tests, docs, CI and tooling.
- **Nothing runs on install.** `composer.json` has no script hooked to a Composer event.
- **A vulnerability is reported privately**, as [`.github/SECURITY.md`](.github/SECURITY.md)
  says — never in a public issue, and an agent never opens one.

## 10. Repository map

```
.
├── AGENTS.md, CLAUDE.md      # this working agreement; CLAUDE.md imports it
├── README.md, LICENSE.md     # consumer-facing overview (Packagist shows it); MIT
├── CHANGELOG.md              # written by the update-changelog workflow — never by hand
├── composer.json             # the package manifest: constraints, autoload, scripts
├── config/repository.php     # the published config: pagination and cache defaults
├── src/
│   ├── LaravelRepository.php                 # the abstract base class applications extend
│   ├── LaravelRepositoryServiceProvider.php  # config, commands, bindings; registers Providers/
│   ├── Contracts/            # RepositoryInterface, CacheableInterface, FilterCriteria, SoftDeletedQuerable
│   ├── Traits/               # the base class's behaviour, one concern each; CacheableRepository is opt-in
│   ├── Filters/Filterable.php  # maps an array of values to <key>Filter methods
│   ├── Cache/                # CacheKey builds the key; RepositoryCache reads, writes and invalidates
│   ├── Fractal/              # CustomScope and CustomParamBag, aliased over Fractal's own classes
│   ├── Serializer/           # DataArraySerializer: the shape of transformed output
│   ├── Providers/            # model-event cache invalidation; the Fractal class aliases
│   ├── Console/Commands/     # make:repository, make:transformer, make:filter and their stubs/
│   └── Exceptions/           # LaravelRepositoryException, UnkeyableValueException
├── tests/                    # Unit/, Feature/, Fixtures/, TestCase.php, Pest.php
├── docs/
│   ├── README.md             # the documentation map
│   ├── user-guide/           # for people who install the package
│   ├── maintainer-guide/     # for people who change it; adr/ holds the decision records
│   └── _templates/           # a starting point for each document type
├── .github/                  # CONTRIBUTING.md, SECURITY.md, issue config, dependabot.yml, workflows/
├── .php_cs.dist.php, phpstan.neon.dist, phpunit.xml.dist, .editorconfig
├── composer, php             # Docker wrappers for machines without PHP
├── vendor/, build/, coverage/  # generated, git-ignored, never edited
└── sample/                   # reference material from another project — not part of the package
```

What each class does, and how a call flows through them, is in
[`maintainer-guide/architecture.md`](docs/maintainer-guide/architecture.md).

## 11. Quick checklist

- [ ] Read `AGENTS.md`, [`docs/README.md`](docs/README.md), the relevant ADRs and the
      `user-guide/` pages for the feature involved.
- [ ] Which skills fit this task? Load only those, and name them — process skills first (§12).
- [ ] Does this need an ADR? If yes — write it, `Status: Proposed`, index it, and stop.
- [ ] Does a consumer see a difference? Then write the `user-guide/api-reference.md` change
      with it, with real examples and the semver impact.
- [ ] Any undetermined naming, default or behaviour decision? Ask with options and a
      recommendation (§4).
- [ ] ADR approved by the owner? Only then write code.
- [ ] Package invariants respected (§6)? Does it run on PHP 8.2 and hold on Laravel 12 and 13?
- [ ] Complete the whole approved scope in one pass.
- [ ] Comments only where they explain *why* (§7).
- [ ] Security: run the per-change rows that apply (§9). Any doubt → ask, never assume.
- [ ] `user-guide/`, `maintainer-guide/`, `README.md`, `AGENTS.md` and
      `maintainer-guide/adr/index.md` updated as needed (§8); every example checked by running it.
- [ ] Tests written or updated — happy path **and** the obvious failures (ADR-0004).
- [ ] `composer test` and `composer analyse` pass.
- [ ] Leave everything uncommitted for the owner's review, with a proposed commit message.

## 12. Skills

Contributors here — human and AI — may have installed **skills**: packaged workflows for
brainstorming, debugging, TDD, code review, Laravel, PHP and more. **Use them.** Left alone,
they go unused, and the same task gets a rigorous treatment one day and an ad-hoc one the next.

They are recommendations about *method*. This file is *authority*
([ADR-0001](docs/maintainer-guide/adr/ADR-0001-adr-driven-development-workflow.md)).

### 12.1 Order of precedence

```
1. AGENTS.md, docs/maintainer-guide/   binding   — this working agreement and the ADRs
2. Skills                              advisory  — invoke freely; follow unless (1) says otherwise
3. Default behaviour                   last      — only where neither of the above covers the situation
```

**A skill never grants permission this repository withholds:**

| No skill authorises… | Because |
|---|---|
| Writing package code before an approved ADR | §2 · ADR-0001 |
| `git commit`, `git push`, tags, rebase, or switching branches | §3 |
| A tag, a GitHub release, or an edit to `CHANGELOG.md` | §3 |
| Adding a dependency, or changing test / analysis / CI / release tooling | §2 · §6 |
| A documentation layout other than `docs/user-guide/`, `docs/maintainer-guide/` and `docs/_templates/`, including a skill's own spec or plan folder | §8 · ADR-0002 |
| Changing observable behaviour without a semver decision | §6 · ADR-0005 |
| Explanatory *what*-comments, banners, or `=====` section headers | §7 |
| Deciding an API, default or security question on the owner's behalf | §4 · §9 · ADR-0003 · ADR-0006 |
| Asserting Laravel, Eloquent or Fractal behaviour from recall | §4 — check the installed code |

An agent following a skill faithfully can produce work that looks disciplined, cites a
recognised process, and has quietly bypassed the gate this project exists around. The violation
is invisible in the diff, because the diff looks like good work.

### 12.2 Which skill, when

- **Process skills come first** (brainstorming, systematic debugging, test-driven development,
  verification before completion). They set the approach; implementation skills (Laravel, PHP,
  code review, documentation) carry it out.
- **Any installed skill may be used, under this file.** No skills are vendored into this
  repository; doing so would be its own ADR.
- **Skills' scripts and CLI commands are proposals.** They run only when the approved ADR covers
  them or the owner says yes — especially anything that installs, publishes or writes outside
  the working tree.

### 12.3 Skills stop at the gate

```
brainstorming ──> ADR (Proposed) + api-reference ──> OWNER APPROVES ──> implementation skills
                                                          ▲
                                       nothing crosses this line without it
```

A skill whose workflow ends with "now implement" ends, here, at `Status: Proposed`. A skill
whose workflow ends with "commit" or "open a PR" ends at a proposed commit message.

### 12.4 Name the skill; report what you dropped

**Name it.** When a skill is invoked, say so, so the owner can see what method produced the
change.

**Report what you dropped.** When a rule above cuts a skill's workflow short, say which skill,
which step, and which rule overrode it.
