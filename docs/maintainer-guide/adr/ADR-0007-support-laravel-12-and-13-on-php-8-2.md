# ADR-0007 — Support Laravel 12 and 13 on PHP 8.2 and up

- **Status:** Approved
- **Date:** 2026-12-08
- **Deciders:** Puncoz Nepal
- **Approved by:** Puncoz Nepal — by instructing that the changes of pull request #11 be made
- **Approved on:** 2026-12-08
- **Supersedes:** —
- **Superseded by:** —
- **Documents:** `README.md`; `AGENTS.md` §1, §5, §11; `docs/user-guide/index.md`;
  `docs/user-guide/getting-started.md`; `docs/maintainer-guide/development.md`;
  `docs/maintainer-guide/index.md`; `docs/maintainer-guide/architecture.md`

## Context

The decision originates in pull request #11 (`fix/ci-composer-advisories`, by @tmgbedu). Its
changes were applied to the working tree at the owner's instruction, and the pull request is
closed in favour of that.

- Composer 2.9 and newer refuses to install a release that has a published security advisory.
- Advisory [PKSA-mdq4-51ck-6kdq](https://packagist.org/security-advisories/PKSA-mdq4-51ck-6kdq)
  (CVE-2026-48019) affects `>=9.0.0,<10.0.0`, `>=10.0.0,<11.0.0` and `>=11.0.0,<12.0.0` in
  full: no release of Laravel 9, 10 or 11 is free of it. Those lines can no longer be installed
  by the test matrix, so CI cannot test them.
- On Laravel 12 and 13, the advisories published up to 2026-12-04 leave `12.74.0` and
  `13.44.1` as the first releases with none against them (PKSA-7567-ypy7-f3yn affects
  `<12.74.0` and `>=13.0.0,<13.44.1`). Checked on 2026-12-08 against
  `https://packagist.org/api/security-advisories/?packages[]=laravel/framework`.
- Laravel 12 requires PHP 8.2 and Laravel 13 requires PHP 8.3.

## Decision

- **Runtime requirements:** `php` `^8.2`; `illuminate/database` and `illuminate/support`
  `^12.74|^13.44.1`. `league/fractal` stays `^0.20.1`.
- **Dev requirements:** `larastan/larastan` `^3.0`, `orchestra/testbench` `^10.0|^11.0`,
  `pestphp/pest` and `pestphp/pest-plugin-laravel` `^3.0|^4.0`,
  `phpstan/phpstan-deprecation-rules` `^2.0`, `phpstan/phpstan-phpunit` `^2.0`.
- **Test matrix:** PHP 8.2, 8.3, 8.4, 8.5 against Laravel 12 (Testbench 10) and Laravel 13
  (Testbench 11), without PHP 8.2 on Laravel 13, each on `prefer-lowest` and `prefer-stable`.
- **GitHub Actions** move to their current majors: `actions/checkout@v7`,
  `stefanzweifel/git-auto-commit-action@v7`, `dependabot/fetch-metadata@v3`,
  `ramsey/composer-install@v4`.
- The Laravel minimums are the first releases with no published advisory. When a later
  advisory covers a minimum, it is raised to the first unaffected release.

## Public API and semver impact

**Major.** Dropping PHP 8.0 and 8.1 and Laravel 9, 10 and 11 removes supported versions
(ADR-0005), so this ships as **2.0.0**. No class, method, config key or behaviour changes.

An application on Laravel 12 or 13 below the new minimums must update Laravel to install 2.x.
Applications on Laravel 9 to 11, or PHP 8.0 or 8.1, stay on 1.x.

Not decided, and for the owner to settle before release: whether the 1.x line receives fixes
after 2.0.0, and how a later raise of a Laravel minimum within 12 or 13 is versioned
(`docs/maintainer-guide/release.md`).

## Options considered

| Option | Pros | Cons | Verdict |
|---|---|---|---|
| A — Drop Laravel 9 to 11; require the first advisory-free 12 and 13 releases | CI resolves and tests everything the package claims to support, including `prefer-lowest` | A major release; applications on old Laravel stay on 1.x | Chosen |
| B — Keep the constraints, remove 9 to 11 from the matrix only | No major release | The package would claim support for versions nothing tests and Composer refuses to install | Rejected |
| C — Keep the old lines by disabling Composer's advisory check in CI | Old lines keep being tested | Tests against releases with a known unfixed vulnerability, which consumers on current Composer cannot install anyway | Rejected |
| D — Drop 9 to 11 but keep `^12.0\|^13.0` | Looser constraint for consumers | `prefer-lowest` cannot resolve, so the lowest supported versions are untested | Rejected |

## Consequences

**Positive**

- CI is green again and covers exactly what `composer.json` allows.
- `src/` may use PHP 8.2 features.

**Negative / accepted trade-offs**

- A major version for a change with no API difference.
- The Laravel minimums are high patch versions and will need raising as advisories appear;
  each raise forces consumers to update Laravel first.
- Applications on Laravel 9 to 11 get no further features.

## Security considerations

This change exists because of a security advisory. It stops the package from declaring support
for Laravel releases with a known, unfixed vulnerability. It adds no query, cache entry, file
write or secret.

The workflow action bumps change third-party code that runs with `contents: write`
(`php-cs-fixer.yml`, `update-changelog.yml`, `dependabot-auto-merge.yml`). The new majors were
confirmed to exist as tags or branches of their repositories on 2026-12-08; their changelogs
were not reviewed. Actions remain pinned by major tag, not by commit SHA — a residual risk
already listed in `docs/maintainer-guide/security.md`.

## Implementation notes

- [x] `composer.json` — the constraints above. `composer validate` passes.
- [x] `.github/workflows/` — the matrix and the action versions.
- [x] `CHANGELOG.md` — the pull request's entries under *Unreleased*, added by hand at the
      owner's instruction; an exception to the rule that the release workflow owns that file.
- [x] Tests — no test changes: no behaviour changed. `composer update` reported no advisories;
      `composer test` (151 tests) and `composer analyse` pass locally on PHP 8.6 with Laravel
      12.75.0. **Not run locally:** Laravel 13, `prefer-lowest`, and PHP 8.2 to 8.5. CI is what
      verifies those.

## Docs to update on implementation

- [x] `README.md` — a Requirements section; the feature line
- [x] `AGENTS.md` — §1, §4, §5, §11
- [x] `docs/user-guide/index.md`, `docs/user-guide/getting-started.md`
- [x] `docs/maintainer-guide/development.md` — the matrix; how advisories decide the minimums
- [x] `docs/maintainer-guide/index.md`, `architecture.md`, `release.md`
- [x] `docs/maintainer-guide/adr/index.md`
